<?php

namespace App\Support;

use App\Jobs\SendNotice;
use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/** E-mails about what happens in the business, to the client and to the administrator, each in their language. */
class Notify
{
    /** type => subject, lines, text of the button */
    private const TEXTS = [
        'welcome' => ['Welcome to :brand', ['Your account is ready. Sign in with :email to order hosting, see your sites and pay your invoices.', 'If you do not have a password yet, choose one on the sign-in page, where it says you forgot it.'], 'Open the client area'],
        'ready' => [':domain is ready', ['Your hosting for :domain was created. The access details are in your client area.'], 'Open the client area'],
        'removed' => [':domain was removed', ['Your hosting for :domain was removed from the server.'], null],
        'invoice' => ['Invoice :number', ['Your invoice :number of :total is due on :date.'], 'View invoice'],
        'soon' => ['Reminder: invoice :number is due on :date', ['Your invoice :number of :total is due on :date.', 'If you have already paid, ignore this message.'], 'View invoice'],
        'overdue' => ['Invoice :number is overdue', ['Your invoice :number of :total was due on :date and is still unpaid.', 'If you have already paid, ignore this message.'], 'View invoice'],
        'final' => ['Last notice: your hosting will be suspended', ['Your invoice :number of :total was due on :date and is still unpaid.', 'Without payment, these sites will be suspended on :limit: :domains'], 'View invoice'],
        'paid' => ['Payment received: invoice :number', ['We received your payment of :total. Thank you.'], 'View invoice'],
        'suspended' => ['Your hosting is suspended', ['Invoice :number of :total is unpaid, so these sites were suspended: :domains', 'Nothing was deleted. Pay the invoice and the sites come back online.'], 'View invoice'],
        'active' => ['Your hosting is active again', ['These sites are active again: :domains'], 'Open the client area'],
        'disk_soon' => ['You are using :percent% of your disk space', ['Your sites on the plan :plan use :used of :limit.', 'Delete files you do not need, or ask us for a larger plan.'], 'Open the client area'],
        'disk_full' => ['Your disk space is full', ['Your sites on the plan :plan use :used of :limit.', 'Nothing was deleted and your sites stay online. Delete files you do not need, or ask us for a larger plan.'], 'Open the client area'],
        'admin_disk' => ['The disk of :server is :percent% full', ['Free space: :free. A full disk stops every site on the server.', 'The list of subscriptions shows how much each site uses.'], 'Open the panel'],
        'admin_client' => ['New client: :name', [':name (:email) created an account.'], 'Open the panel'],
        'admin_order' => ['New order: :domain', [':name ordered the plan :plan for :domain.'], 'Open the panel'],
        'admin_failed' => ['Attention: :domain', ['The last action on :domain did not work: :error'], 'Open the panel'],
        'admin_delete' => ['Deletion requested: :domain', [':name asked for :domain to be deleted. Nothing is deleted until you do it.'], 'Open the panel'],
        'admin_paid' => ['Payment received: :total', [':name paid invoice :number online.'], 'View invoice'],
        'admin_final' => ['Overdue invoice: :name', ['Invoice :number of :total was due on :date and is still unpaid.', 'Without payment, these sites will be suspended on :limit: :domains'], 'View invoice'],
        'admin_suspended' => ['Suspended for non-payment: :name', ['Invoice :number of :total is unpaid, so these sites were suspended: :domains'], 'View invoice'],
        'admin_licence' => ['There is a problem with your Pro licence', [':error', 'If it is not solved, the Pro functions stop in a few days.'], 'Open the panel'],
        'admin_pro' => ['ClientSpace Pro is active', ['clientspace.info gave this panel a free Pro licence. There is nothing to install or pay.'], 'Open the panel'],
    ];

    private const GOOD = ['ready', 'paid', 'active', 'admin_paid', 'admin_pro'];

    private const BAD = ['overdue', 'final', 'suspended', 'admin_failed', 'admin_final', 'admin_suspended', 'admin_licence', 'disk_full', 'admin_disk'];

    /** Is there a mail server to send through? */
    public static function ready(): bool
    {
        return ! config('clientspace.demo') && (Setting::get('smtp_host') || ! in_array(config('mail.default'), ['log', 'array', null], true));
    }

    public static function clientsOn(): bool
    {
        return self::ready() && Setting::get('notify_clients', '1') === '1';
    }

    public static function client(?User $user, string $type, array $data = [], ?string $url = null, ?string $key = null): ?Notice
    {
        // the administrator's own sites need no letters to themselves
        return $user && ! $user->is_admin && self::clientsOn() ? self::queue($user, $type, $data, $url, $key) : null;
    }

    public static function admin(string $type, array $data = [], ?string $url = null, ?string $key = null): void
    {
        if (! self::ready() || Setting::get('notify_admin', '1') !== '1') {
            return;
        }
        foreach (User::where('is_admin', true)->get() as $admin) {
            self::queue($admin, $type, $data, $url ?? route('admin.dashboard'), $key ? $key.':'.$admin->id : null);
        }
    }

    /** What the messages about an invoice say. */
    public static function invoice(Invoice $invoice): array
    {
        return ['number' => $invoice->number, 'total' => $invoice->money($invoice->total),
            'date' => $invoice->due_at->format(Setting::dateFormat()), 'name' => $invoice->client['name'] ?? ''];
    }

    /** The numbers of the message, as a small table. @return array<int, array{0: string, 1: string}> */
    private static function facts(string $type, array $data, string $lang): array
    {
        $labels = (str_starts_with($type, 'admin_') ? ['name' => 'Client', 'email' => 'E-mail', 'plan' => 'Plan'] : [])
            + (str_starts_with($type, 'disk_') ? ['plan' => 'Plan', 'used' => 'Used', 'limit' => 'Included'] : [])
            + ['number' => 'Invoice', 'total' => 'Total'] + (isset($data['number']) ? ['date' => 'Due'] : []) + ['domains' => 'Sites', 'domain' => 'Sites'];
        $facts = [];
        foreach ($labels as $key => $label) {
            if (trim((string) ($data[$key] ?? '')) !== '') {
                $facts[] = [__($label, [], $lang), (string) $data[$key]];
            }
        }

        return $facts;
    }

    private static function queue(User $user, string $type, array $data, ?string $url, ?string $key): ?Notice
    {
        try {
            if ($key && Notice::where('key', $key)->exists()) {
                return null;
            }
            $lang = $user->locale ?: (Setting::get('default_language') ?: config('app.locale'));
            $brand = Letter::name();
            $data += ['brand' => $brand];
            [$subject, $lines, $button] = self::TEXTS[$type];
            $notice = Notice::create([
                'key' => $key, 'user_id' => $user->id, 'to' => $user->email, 'type' => $type, 'status' => 'queued',
                'subject' => mb_substr(__($subject, $data, $lang), 0, 250),
                'body' => ['facts' => self::facts($type, $data, $lang)] + Letter::body($lang,
                    __('Hello :name,', ['name' => $user->first_name ?: $user->name], $lang),
                    array_map(fn ($line) => __($line, $data, $lang), $lines),
                    Letter::link($url), $button ? __($button, [], $lang) : null,
                    in_array($type, self::GOOD, true) ? 'good' : (in_array($type, self::BAD, true) ? 'bad' : 'info')),
            ]);
            SendNotice::dispatch($notice->id);

            return $notice;
        } catch (UniqueConstraintViolationException) {
            return null;
        } catch (\Throwable $e) {
            // a letter that fails never stops the payment, order or site it is about
            Log::error("Notice {$type} to user {$user->id}: ".$e->getMessage());

            return null;
        }
    }
}
