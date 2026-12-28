<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Setting;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** The daily round of the business: invoices, reminders, last notice, suspension, and back when it is paid. */
class Billing
{
    /** Days between the last notice and the suspension. */
    public const NOTICE_DAYS = 2;

    public static function days(string $key, int $default): int
    {
        return (int) Setting::get($key, (string) $default);
    }

    public static function suspends(): bool
    {
        return Setting::get('suspend_auto', '0') === '1';
    }

    /** @return array<string, int> what was done */
    public static function daily(): array
    {
        $done = ['invoices' => 0, 'reminders' => 0, 'suspended' => 0];
        return Cache::lock('billing-daily', 1800)->get(function () use ($done) {
            if (Setting::get('invoice_auto', '0') === '1') {
                $done['invoices'] = Invoice::generateDue();
            }
            if (config('clientspace.demo')) {
                return $done;
            }
            $open = Invoice::with('user')->where('status', 'unpaid')->where('total', '>', 0)
                ->where('id', '>', (int) Setting::get('notices_since', '0'))->orderBy('due_at')->get();
            foreach ($open as $invoice) {
                try {
                    if ($invoice->user && ! $invoice->user->is_admin) {
                        self::follow($invoice, $done);
                    }
                } catch (\Throwable $e) {
                    report($e); // one client's problem does not stop the others
                }
            }
            self::licence();

            return $done;
        }) ?: $done;
    }

    private static function follow(Invoice $invoice, array &$done): void
    {
        $late = (int) $invoice->due_at->copy()->startOfDay()->diffInDays(today()); // negative: days still to go
        $data = Notify::invoice($invoice);
        $url = route('client.invoices.show', $invoice);
        $limit = self::days('suspend_days', 14);
        $sites = self::suspends() ? self::sites($invoice, 'Active') : collect();

        if ($sites->isNotEmpty() && $late >= $limit - self::NOTICE_DAYS) {
            $key = "invoice:{$invoice->id}:final";
            $notice = Notice::where('key', $key)->first();
            if ($notice?->status === 'failed') {
                $notice->delete(); // it never arrived: warn again, with a new date
                $notice = null;
            }
            $more = ['domains' => $sites->pluck('domain')->implode(', ')];
            if (! $notice) {
                $day = $invoice->due_at->copy()->addDays($limit)->max(today()->addDays(self::NOTICE_DAYS));
                $more['limit'] = $day->format(Setting::dateFormat());
                if (Notify::client($invoice->user, 'final', $data + $more, $url, $key)) {
                    $done['reminders']++;
                    Notify::admin('admin_final', $data + $more, route('admin.invoices.show', $invoice), "invoice:{$invoice->id}:admin_final");
                }

                return;
            }
            // nobody is suspended without having been warned: the notice went out, and the days it gave are over.
            // updated_at is when it was really sent, also when the administrator sent it again later
            if ($late >= $limit && $notice->status === 'sent' && $notice->updated_at->copy()->startOfDay()->lte(today()->subDays(self::NOTICE_DAYS))) {
                self::suspend($invoice, $sites, $data, $url, $done);
            }

            return;
        }

        $before = self::days('remind_before', 3);
        $stage = match (true) {
            $late >= self::days('remind_second', 7) => 'overdue2',
            $late >= self::days('remind_first', 1) => 'overdue1',
            $late <= 0 && -$late <= $before && $invoice->created_at->lt(today()) => 'soon',
            default => null,
        };
        if ($stage && Notify::client($invoice->user, $stage === 'soon' ? 'soon' : 'overdue', $data, $url, "invoice:{$invoice->id}:{$stage}")) {
            $done['reminders']++;
        }
    }

    private static function suspend(Invoice $invoice, Collection $sites, array $data, string $url, array &$done): void
    {
        $gone = [];
        foreach ($sites as $sub) {
            $error = Hosting::suspend($sub, 'overdue');
            if ($error === null) {
                $gone[] = $sub->domain;
            } else {
                Notify::admin('admin_failed', ['domain' => $sub->domain, 'error' => $error], route('admin.subscriptions.index'), "suspend:{$invoice->id}:{$sub->id}:".today()->toDateString());
            }
        }
        if ($gone) {
            $done['suspended'] += count($gone);
            $data['domains'] = implode(', ', $gone);
            Notify::client($invoice->user, 'suspended', $data, $url);
            Notify::admin('admin_suspended', $data, route('admin.invoices.show', $invoice));
        }
    }

    /** The client's hostings that an invoice charges. A one-off invoice charges none, so it never suspends anything. */
    private static function sites(Invoice $invoice, string $status): Collection
    {
        $plans = array_unique(array_column($invoice->periods(), 'plan_id'));

        return $plans && $invoice->user_id
            ? Subscription::with('server')->where('user_id', $invoice->user_id)->whereIn('plan_id', $plans)->where('status', $status)->get()
            : collect();
    }

    /** An invoice was paid or cancelled: what was suspended because of it comes back, unless another one still holds it. */
    public static function settled(Invoice $invoice): void
    {
        $sites = self::sites($invoice, 'Suspended')->where('suspended_by', 'overdue');
        if ($sites->isEmpty()) {
            return;
        }
        $holding = Invoice::where('user_id', $invoice->user_id)->where('status', 'unpaid')
            ->where('due_at', '<=', today()->subDays(self::days('suspend_days', 14)))->get()
            ->flatMap->periods()->pluck('plan_id')->unique();
        $back = [];
        foreach ($sites->whereNotIn('plan_id', $holding) as $sub) {
            $error = Hosting::unsuspend($sub);
            if ($error === null) {
                $back[] = $sub->domain;
            } else {
                Notify::admin('admin_failed', ['domain' => $sub->domain, 'error' => $error], route('admin.subscriptions.index'));
            }
        }
        if ($back) {
            Notify::client($invoice->user, 'active', ['domains' => implode(', ', $back)], route('dashboard'));
        }
    }

    /** The administrator hears about a licence problem before Pro stops. */
    private static function licence(): void
    {
        $url = route('admin.settings.license');
        if (License::key() !== '' && ($error = (string) Setting::get('license_error', '')) !== '') {
            Notify::admin('admin_licence', ['error' => $error], $url, 'licence:'.md5($error).':'.today()->format('o-W'));
        }
    }
}
