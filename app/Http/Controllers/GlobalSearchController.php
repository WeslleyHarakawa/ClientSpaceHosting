<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Server;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['groups' => []]);
        }
        $like = '%'.$q.'%';
        $groups = [];

        $clients = User::query()
            ->where(function ($w) use ($like): void {
                $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company', 'like', $like)
                    ->orWhere('cp_username', 'like', $like);
            })
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'email', 'company']);
        if ($clients->isNotEmpty()) {
            $groups[] = [
                'type' => 'Clients',
                'icon' => 'fa-users',
                'items' => $clients->map(fn (User $c): array => [
                    'label' => (string) $c->name,
                    'sub' => trim((string) ($c->company ? $c->company.' · ' : '').$c->email),
                    'url' => route('admin.clients.show', $c),
                ])->all(),
            ];
        }

        $subscriptions = Subscription::query()
            ->with('user:id,name')
            ->where(function ($w) use ($like): void {
                $w->where('domain', 'like', $like)
                    ->orWhere('cp_user', 'like', $like)
                    ->orWhere('db_name', 'like', $like);
            })
            ->orderBy('domain')
            ->limit(5)
            ->get();
        if ($subscriptions->isNotEmpty()) {
            $groups[] = [
                'type' => 'Subscriptions',
                'icon' => 'fa-cloud',
                'items' => $subscriptions->map(fn (Subscription $s): array => [
                    'label' => (string) $s->domain,
                    'sub' => trim((string) ($s->status.' · '.($s->user?->name ?? ''))),
                    'url' => route('admin.subscriptions.show', $s),
                ])->all(),
            ];
        }

        $servers = Server::query()
            ->where(function ($w) use ($like): void {
                $w->where('name', 'like', $like)->orWhere('hostname_or_ip', 'like', $like);
            })
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'hostname_or_ip']);
        if ($servers->isNotEmpty()) {
            $groups[] = [
                'type' => 'Servers',
                'icon' => 'fa-server',
                'items' => $servers->map(fn (Server $s): array => [
                    'label' => (string) $s->name,
                    'sub' => $s->locked() ? __('Needs Pro') : (string) $s->hostname_or_ip,
                    'url' => route('admin.servers.show', $s),
                ])->all(),
            ];
        }

        $plans = Plan::query()
            ->where('name', 'like', $like)
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'price_monthly']);
        if ($plans->isNotEmpty()) {
            $groups[] = [
                'type' => 'Hosting Plans',
                'icon' => 'fa-box',
                'items' => $plans->map(fn (Plan $p): array => [
                    'label' => (string) $p->name,
                    'sub' => \App\Models\Setting::money($p->price_monthly).'/mo',
                    'url' => route('admin.plans.show', $p),
                ])->all(),
            ];
        }

        return response()->json(['groups' => $groups]);
    }
}
