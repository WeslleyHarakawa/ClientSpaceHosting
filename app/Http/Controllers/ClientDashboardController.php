<?php
namespace App\Http\Controllers;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientDashboardController extends Controller {
    public function index() {
        return view('client.dashboard', [
            'plans' => Plan::where('is_active', true)->get(),
            'open' => \App\Models\Invoice::where('user_id', auth()->id())->where('status', 'unpaid')->get(),
            'mySubscriptions' => Subscription::where('user_id', auth()->id())->with(['plan', 'server'])->get(),
        ]);
    }

    public function checkout(Plan $plan) {
        abort_unless($plan->is_active, 404);

        return view('client.checkout', compact('plan'));
    }

    /** One order at a time for each client: a double click must not create two, nor pass the limits of the plan. */
    public function processCheckout(Request $request) {
        try {
            return \Illuminate\Support\Facades\Cache::lock('order:'.auth()->id(), 60)->block(20, fn () => $this->order($request));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return back()->withInput()->withErrors(['domain' => __('Your last order is still being saved. Wait a moment and try again.')]);
        }
    }

    private function order(Request $request) {
        $rules = [
            'plan_id' => ['required', \Illuminate\Validation\Rule::exists('plans', 'id')->where('is_active', true)],
            'site_type' => 'required|string|in:php,wordpress,static,nodejs,python,reverse-proxy,redirect',
            'site_user' => ['required', 'string', 'max:32', 'regex:/^[a-z][a-z0-9]*$/', 'not_in:root,clp,mysql,www-data,nobody,admin,ubuntu,debian'],
            'site_password' => self::PASSWORD,
            'agree_tos' => \App\Models\Setting::get('terms_url') || \App\Models\Setting::get('privacy_url') ? 'required' : 'nullable',
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i'],
            'subdomain' => ['nullable', 'string', 'max:63', 'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/i'],
            'php_version' => ['nullable', 'regex:/^\d\.\d$/'],
            'nodejs_version' => ['nullable', 'regex:/^\d{2}$/'],
            'python_version' => ['nullable', 'regex:/^\d\.\d{1,2}$/'],
            'vhost_template' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9 ._+-]+$/'],
            'app_port' => ['nullable', 'integer', 'between:1024,65535'],
            'reverse_proxy_url' => array_merge(['required_if:site_type,reverse-proxy'], Subscription::proxyRules(true)),
        ];
        $typed = $request->domain_type === 'subdomain' ? null : strtolower(trim((string) $request->domain));
        $rules['redirect_url'] = array_merge(['required_if:site_type,redirect'], Subscription::redirectRules($typed));

        $user = auth()->user();
        $must = !$user->phone || !$user->address ? 'required' : 'nullable';
        $rules += ['phone' => "$must|string|max:40", 'address' => "$must|string|max:255", 'city' => "$must|string|max:120", 'zip' => "$must|string|max:20",
            'country' => "$must|string|max:2", 'state' => 'nullable|string|max:120', 'company' => 'nullable|string|max:255'];

        $request->validate($rules);

        if ($request->has('phone') && $request->phone) {
            $user->update([
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'zip' => $request->zip,
                'country' => $request->country,
                'company' => $request->company ?? $user->company,
            ]);
        }

        if ($request->domain_type === 'subdomain') {
            $subdomain = strtolower(trim($request->subdomain));
            if (!$subdomain) return back()->withInput()->withErrors(['subdomain' => __('Please enter a subdomain name.')]);
            if (!preg_match('/^[a-z0-9\-]+$/', $subdomain)) return back()->withInput()->withErrors(['subdomain' => __('Only lowercase letters, numbers, and hyphens.')]);
            $base = Plan::findOrFail($request->plan_id)->baseDomain();
            if (!$base) return back()->withInput()->withErrors(['subdomain' => __('Subdomains are not enabled. Use your own domain.')]);
            $domain = $subdomain . '.' . $base;
        } else {
            if (!$request->domain) return back()->withInput()->withErrors(['domain' => __('Please enter your domain.')]);
            $domain = strtolower(trim($request->domain));
        }

        if ($mine = Subscription::where('domain', $domain)->where('user_id', $user->id)->where('status', 'Provisioning')->first()) {
            return redirect()->route('client.subscription.show', $mine); // the same order, sent twice
        }
        if (Subscription::where('domain', $domain)->exists()) {
            return back()->withInput()->withErrors(['domain' => __('This domain is already registered.')]);
        }
        if (Subscription::reserved($domain, $user->id)) {
            return back()->withInput()->withErrors(['domain' => __('This name is reserved. Choose another one.')]);
        }

        $plan = Plan::findOrFail($request->plan_id);
        if ($limit = $plan->limitMessage($user->id, $request->site_type)) {
            return back()->withInput()->withErrors(['plan_id' => $limit]);
        }
        if ($request->site_type === 'redirect' && ! $plan->allowsRedirects()) {
            return back()->withInput()->withErrors(['plan_id' => __('This plan does not include redirects.')]);
        }
        // the form only offers what the plan includes; a request made by hand gets the same answer
        if ($wrong = $this->outsidePlan($request, $plan)) {
            return back()->withInput()->withErrors([$wrong => __('This plan does not include that option.')]);
        }
        $server = $plan->targetServer();
        if ($server && ! \App\Support\Host::available($server)) { return back()->withInput()->with('error', __('This is not available right now. Please contact support.')); }
        if (!$server) return back()->withInput()->withErrors(['server' => __('No active server available.')]);

        $siteUser = strtolower($request->site_user);
        if (Subscription::where('server_id', $server->id)->where('cp_user', $siteUser)->exists()) {
            return back()->withInput()->withErrors(['site_user' => __('This username is already in use. Choose another one.')]);
        }
        try {
            // sites that are on the server without being in the panel
            $taken = \App\Support\Host::taken($server, $domain, $siteUser);
        } catch (\RuntimeException $e) {
            report($e);
            $taken = null; // asked again before the site is created
        }
        if ($taken) {
            return back()->withInput()->withErrors($taken === 'domain'
                ? ['domain' => __('This domain is already registered.')]
                : ['site_user' => __('This username is already in use. Choose another one.')]);
        }
        $sitePass = $request->site_password;
        $siteType = $request->site_type;
        $phpVersion = $request->php_version ?: $plan->phpVersions()[0];
        $vhostTemplate = $request->vhost_template ?: 'Generic';
        $dbName = null; $dbUser = null; $dbPass = null;

        // Default database credentials
        // two clients may both have a "shop": database names are shared by the whole server
        $dbName = rtrim(Str::limit(explode('.', $domain)[0], 16, ''), '-').'-'.Str::lower(Str::random(4));
        $dbUser = substr($dbName . 'usr', 0, 32);
        $dbPass = Str::random(16) . '!A1';

        $proxyUrl = null;
        switch ($siteType) {
            case 'wordpress':
                $vhostTemplate = 'WordPress';
                break;
            case 'static':
                $phpVersion = null;
                $vhostTemplate = 'Static HTML';
                break;
            case 'nodejs':
                $phpVersion = null;
                $vhostTemplate = 'Node.js ' . ($request->nodejs_version ?? \App\Support\SiteOptions::get('nodejs_versions')[0]);
                break;
            case 'python':
                $phpVersion = null;
                $vhostTemplate = 'Python ' . ($request->python_version ?? \App\Support\SiteOptions::get('python_versions')[0]);
                break;
            case 'reverse-proxy':
                $phpVersion = null;
                $vhostTemplate = 'Reverse Proxy';
                $proxyUrl = $request->reverse_proxy_url;
                break;
            case 'redirect':
                $phpVersion = collect(\App\Support\SiteOptions::get('php_versions'))->sort('version_compare')->last();
                $vhostTemplate = 'Redirect';
                $dbName = $dbUser = $dbPass = null;
                break;
        }

        // WordPress specific install
        $wpUser = $siteType === 'wordpress' ? 'admin_' . $siteUser : null;
        $wpPass = $siteType === 'wordpress' ? Str::random(16) . '!Wp' : null;

        // Save subscription FIRST (before provisioning)
        try {
        $subscription = Subscription::create([
            'user_id' => auth()->id(),
            'plan_id' => $plan->id,
            'server_id' => $server->id,
            'domain' => $domain,
            'site_type' => $siteType,
            'redirect_url' => $siteType === 'redirect' ? $request->redirect_url : null,
            'cp_user' => $siteUser,
            'cp_password' => $sitePass,
            'db_name' => $dbName,
            'db_user' => $dbUser,
            'db_password' => $dbPass,
            'wp_user' => $wpUser,
            'wp_password' => $wpPass,
            'vhost_template' => $vhostTemplate,
            'php_version' => $phpVersion,
            'status' => 'Provisioning',
            'on_server' => false,
            'next_due_date' => Subscription::firstDue((int) auth()->id(), $plan),
        ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['domain' => __('This domain is already registered.')]);
        }

        $subscription->provisionInBackground($proxyUrl, in_array($siteType, ['nodejs', 'python'], true) ? $request->integer('app_port') ?: null : null);

        \App\Support\Notify::admin('admin_order', ['name' => $user->name, 'plan' => $plan->name, 'domain' => $domain], route('admin.subscriptions.show', $subscription));
        \Log::info("Provisioning started in background for {$domain} (subscription #{$subscription->id})");

        return redirect()->route('client.subscription.show', $subscription)->with('success', __('Your hosting for :domain is being provisioned. It will be ready in a few seconds.', ['domain' => $domain]));
    }

    /** The field that asks for something the plan does not include, or null. */
    private function outsidePlan(Request $request, Plan $plan): ?string
    {
        $type = $request->site_type;
        $options = fn (string $list) => \App\Support\SiteOptions::get($list);

        return match (true) {
            $type !== 'redirect' && ! in_array($type, $plan->allowed_site_types ?? ['php', 'wordpress', 'static'], true) => 'site_type',
            in_array($type, ['php', 'wordpress'], true) && $request->php_version && ! in_array($request->php_version, $plan->phpVersions(), true) => 'php_version',
            $type === 'php' && $request->vhost_template && ! in_array($request->vhost_template, $plan->allowed_vhost_templates ?: $options('vhost_templates'), true) => 'vhost_template',
            $type === 'nodejs' && $request->nodejs_version && ! in_array($request->nodejs_version, $options('nodejs_versions')) => 'nodejs_version',
            $type === 'python' && $request->python_version && ! in_array($request->python_version, $options('python_versions')) => 'python_version',
            default => null,
        };
    }

    /** What may be typed as a new password: printable characters, not starting like a command option. */
    public const PASSWORD = ['required', 'string', 'min:8', 'max:72', 'regex:/^[\x21-\x2C\x2E-\x7E][\x20-\x7E]+$/D'];

    /** Runs a change on the server and only then remembers it. */
    private function change(Subscription $subscription, string $action, array $args, array $save, string $done)
    {
        // only the site this client really has: a failed order may carry the name of somebody else's
        if ($subscription->status !== 'Active' || ! $subscription->on_server || ! \App\Support\Host::available($subscription->server)) { return back()->with('error', __('This is not available right now. Please contact support.')); }
        $r = \App\Support\Hosting::run($subscription->server, $action, $args);
        if ($r['exit'] !== 0) {
            \Log::error("{$action} {$subscription->domain}: exit={$r['exit']}", ['out' => $r['output']]);

            return back()->with('error', __('The password was not changed. Please contact support.'));
        }
        $subscription->update($save);

        return back()->with('success', $done);
    }

    public function show(Subscription $subscription) {
        if ($subscription->user_id !== auth()->id()) { abort(403); }
        $subscription->load('plan', 'server');

        return view('client.subscription', compact('subscription'));
    }

    public function changePassword(Request $request, Subscription $subscription) {
        if ($subscription->user_id !== auth()->id()) { abort(403); }
        $new = $request->validate(['new_password' => self::PASSWORD])['new_password'];

        return $this->change($subscription, 'change-password', [$subscription->cp_user, $new, $subscription->domain], ['cp_password' => $new], __('SSH/FTP password updated successfully.'));
    }

    public function changeDbPassword(Request $request, Subscription $subscription) {
        if ($subscription->user_id !== auth()->id()) { abort(403); }
        if (!$subscription->db_name) { return back()->with('error', __('No database for this subscription.')); }
        $new = $request->validate(['new_db_password' => self::PASSWORD])['new_db_password'];

        // the helper also writes it in wp-config.php, or a WordPress site would lose its database
        return $this->change($subscription, 'change-db-password', [$subscription->db_user, $new, $subscription->domain, $subscription->cp_user],
            ['db_password' => $new], __('Database password updated successfully.'));
    }

    public function changeWpPassword(Request $request, Subscription $subscription) {
        if ($subscription->user_id !== auth()->id()) { abort(403); }
        if ($subscription->site_type !== 'wordpress') { return back()->with('error', __('Not a WordPress site.')); }
        $new = $request->validate(['new_wp_password' => self::PASSWORD])['new_wp_password'];

        return $this->change($subscription, 'wp-change-password', [$subscription->domain, $subscription->cp_user, $subscription->wp_user ?: 'admin_'.$subscription->cp_user, $new],
            ['wp_password' => $new], __('WordPress admin password updated successfully.'));
    }

    public function requestDelete(Subscription $subscription) {
        if ($subscription->user_id !== auth()->id()) { abort(403); }
        if (! $subscription->delete_requested) {
            $subscription->update(['delete_requested' => true]);
            \App\Support\Notify::admin('admin_delete', ['name' => auth()->user()->name, 'domain' => $subscription->domain], route('admin.subscriptions.show', $subscription));
        }
        return back()->with('success', __('Deletion request sent to administrator. Your host will be removed soon.'));
    }
}
