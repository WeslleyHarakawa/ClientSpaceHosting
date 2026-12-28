<?php
namespace App\Http\Controllers;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class PlanController extends Controller {
    public function index() { return view('admin.plans.index', ['plans' => Plan::withCount('subscriptions')->get()]); }
    public function create() { return view('admin.plans.create'); }
    public function store(Request $request) {
        Plan::create($this->data($request));
        return redirect()->route('admin.plans.index')->with('success', __('Plan created.'));
    }
    /** The whole form. A box without its tick does not come in the request, and that is an answer too. */
    private function data(Request $request): array {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'price_monthly' => 'required|numeric|min:0|max:999999',
            'price_yearly' => 'nullable|numeric|min:0|max:999999',
            'cp_vhost_template' => 'nullable|string|max:255',
            'max_sites' => 'nullable|integer|min:0',
            'max_redirects' => 'nullable|integer|min:0',
            'disk_gb' => 'nullable|integer|min:1|max:1000000',
            'server_id' => 'nullable|exists:servers,id',
            'allowed_site_types' => 'nullable|array', 'allowed_site_types.*' => 'string|max:64',
            'allowed_php_versions' => 'nullable|array', 'allowed_php_versions.*' => 'string|max:64',
            'allowed_vhost_templates' => 'nullable|array', 'allowed_vhost_templates.*' => 'string|max:64',
        ]);
        if (! \App\Support\Disk::$plans) {
            unset($data['disk_gb']); // needs Pro; a limit saved before stays for when Pro is back
        }
        foreach (['allowed_site_types', 'allowed_php_versions', 'allowed_vhost_templates'] as $list) {
            $data[$list] = array_values($data[$list] ?? []);
        }

        return ['is_free' => $request->boolean('is_free'), 'is_active' => $request->boolean('is_active')] + $data;
    }
    public function edit(Plan $plan) { return view('admin.plans.edit', compact('plan')); }
    public function show(Plan $plan) {
        $plan->loadCount('subscriptions');
        $subscriptions = $plan->subscriptions()->with('user', 'server')->paginate(50);
        return view('admin.plans.show', compact('plan', 'subscriptions'));
    }
    public function update(Request $request, Plan $plan) {
        $plan->update($this->data($request));
        return redirect()->route('admin.plans.index')->with('success', __('Plan updated.'));
    }
    /** Deleting a plan never deletes a site: its sites and redirects move to another plan. */
    public function destroy(Request $request, Plan $plan) {
        $count = $plan->subscriptions()->count();
        $target = null;
        if ($count) {
            $target = $request->filled('move_to') ? Plan::where('id', '!=', $plan->id)->find($request->move_to) : $plan->heir();
            if (! $target) {
                return back()->with('error', __('Create another plan first: the sites of this one need somewhere to go.'));
            }
        }

        DB::transaction(function () use ($plan, $target) {
            if ($target) {
                $plan->subscriptions()->update(['plan_id' => $target->id]);
            }
            $plan->delete();
        });

        return redirect()->route('admin.plans.index')->with('success', $target
            ? __('Plan deleted. :count sites moved to :plan.', ['count' => $count, 'plan' => $target->name])
            : __('Plan deleted.'));
    }
}
