<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;

/** What needs the administrator, on the dashboard. */
class Attention
{
    /** @return array<int, array{text: string, url: string}> */
    public static function items(): array
    {
        $list = [];
        $add = function (int|bool $when, string $text, string $route, array $query = []) use (&$list) {
            if ($when) {
                $list[] = ['text' => __($text, ['count' => (int) $when]), 'url' => route($route, $query)];
            }
        };
        if (! config('clientspace.demo')) {
            $add(! Notify::ready(), 'E-mail is not set up: clients get no invoices, reminders or password links.', 'admin.settings.smtp');
            $add(Setting::get('invoice_auto', '0') !== '1' && Subscription::where('status', 'Active')->whereHas('user', fn ($q) => $q->where('is_admin', false))
                ->whereHas('plan', fn ($q) => $q->where('is_free', false)->where('price_monthly', '>', 0))->exists(),
                'Automatic invoices are off: paid plans are not being charged.', 'admin.settings.automation');
            $add(Notice::where('status', 'failed')->where('created_at', '>', now()->subDays(7))->count(), 'E-mails that could not be sent this week: :count', 'admin.settings.automation');
            $add(Setting::get('license_error', '') !== '' && License::key() !== '', 'There is a problem with your Pro licence', 'admin.settings.license');
        }
        $add(Invoice::where('status', 'unpaid')->where('due_at', '<', today())->count(), 'Overdue invoices: :count', 'admin.invoices.index');
        $add(Subscription::where('delete_requested', true)->count(), 'Deletions requested by clients: :count', 'admin.subscriptions.index');
        $add(Subscription::where('status', 'Failed')->count(), 'Sites that could not be created: :count', 'admin.subscriptions.index', ['status' => 'Failed']);

        $add(count(Disk::over(Disk::FULL)), 'Clients over the disk space of their plan: :count', 'admin.subscriptions.index');
        foreach (Server::where('is_active', true)->whereNotNull('disk_total')->get() as $server) {
            if ($server->diskPercent() >= Disk::WARN) {
                $list[] = ['text' => __('The disk of :server is :percent% full', ['server' => $server->name, 'percent' => $server->diskPercent()]), 'url' => route('admin.servers.index')];
            }
        }

        return $list;
    }
}
