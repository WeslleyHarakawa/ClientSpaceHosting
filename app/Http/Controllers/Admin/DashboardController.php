<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Server;
use App\Models\Plan;
use App\Models\User;

class DashboardController extends Controller {
    public function index() {
        return view('admin.dashboard', [
            'attention' => \App\Support\Attention::items(),
            'totalSubscriptions' => Subscription::where('status', 'Active')->count(),
            'totalServers' => Server::count(),
            'totalClients' => User::count(),
            'mrr' => $this->monthly($this->paying()),
            'recentSubs' => Subscription::with(['user', 'plan'])->latest()->take(5)->get(),
        ]);
    }

    public function mrr() {
        $rows = $this->paying();

        return view('admin.mrr', ['rows' => $rows, 'mrr' => $this->monthly($rows)]);
    }

    /** Active paid subscriptions, grouped as they are charged: a plan once per client, however many sites it holds. */
    private function paying() {
        return Subscription::with(['user', 'plan'])->where('status', 'Active')->get()
            ->filter(fn ($sub) => ! $sub->plan?->is_free && (float) $sub->plan?->price_monthly > 0 && $sub->user && ! $sub->user->is_admin)
            ->groupBy(fn ($sub) => $sub->user_id.'-'.$sub->plan_id)
            ->values();
    }

    private function monthly($rows): float {
        return (float) $rows->sum(fn ($row) => $row->first()->plan->price_monthly);
    }
}
