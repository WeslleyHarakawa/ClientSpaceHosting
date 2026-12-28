<?php
namespace App\Http\Controllers;
use App\Models\Subscription;
use App\Models\Server;
use App\Models\Plan;
use App\Models\User;
use App\Support\Hosting;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\ClientController;

class SubscriptionController extends Controller {
    public function index(Request $request) {
        $status = in_array($request->query('status'), ['Active', 'Suspended', 'Provisioning', 'Failed'], true) ? $request->query('status') : null;

        return view('admin.subscriptions.index', [
            'status' => $status,
            'subscriptions' => Subscription::with(['user', 'plan', 'server'])->when($status, fn ($q) => $q->where('status', $status))->get(),
            'lockedServers' => Server::all()->filter->locked()->pluck('id'),
        ]);
    }

    public function show(Subscription $subscription) {
        $subscription->load(['user', 'plan', 'server']);

        return view('admin.subscriptions.show', [
            'subscription' => $subscription,
            'invoices' => \App\Models\Invoice::where('user_id', $subscription->user_id)->orderByDesc('issued_at')->orderByDesc('id')->limit(4)->get(),
        ]);
    }

    /** A new SSH/SFTP password. CloudPanel does not keep them, so the one of an imported site is not known. */
    public function password(Request $request, Subscription $subscription) {
        if ($request->filled('known')) {
            // the one it already has, written by whoever knows it: nothing changes on the server
            $request->validate(['known' => 'in:site,panel,db', 'panel_user' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._@-]+$/D']]);
            if ($request->known === 'panel' && $request->filled('panel_user')) {
                $subscription->panel_user = $request->panel_user;
            }
            $subscription->update([['site' => 'cp_password', 'panel' => 'panel_password', 'db' => 'db_password'][$request->known] => $request->validate(['new_password' => 'required|string|max:200'])['new_password']]);

            return back()->with('success', __('Password saved. Nothing changed on the server.'));
        }
        $new = $request->validate(['new_password' => ClientDashboardController::PASSWORD])['new_password'];
        if (! $subscription->on_server || ! \App\Support\Host::available($subscription->server)) { return back()->with('error', \App\Support\Host::unavailable()); }
        $r = Hosting::run($subscription->server, 'change-password', [$subscription->cp_user, $new, $subscription->domain]);
        if ($r['exit'] !== 0) {
            Log::error("change-password {$subscription->domain}: exit={$r['exit']}", ['out' => $r['output']]);

            return back()->with('error', __('The server did not do it: :error', ['error' => implode(' ', (array) $r['output'])]));
        }
        $subscription->update(['cp_password' => $new]);

        return back()->with('success', __('SSH/FTP password updated successfully.'));
    }

    public function edit(Subscription $subscription) {
        return view('admin.subscriptions.edit', [
            'subscription' => $subscription,
            // the plan it is on, even when it is no longer sold
            'plans' => Plan::where('is_active', true)->orWhere('id', $subscription->plan_id)->get(),
            'users' => User::orderBy('name', 'asc')->get(),
        ]);
    }

    public function update(Request $request, Subscription $subscription) {
        $request->merge(['domain' => is_string($request->domain) ? strtolower(trim($request->domain)) : null]);
        $request->validate([
            'domain' => ['required', 'string', 'max:253', 'regex:/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD', 'unique:subscriptions,domain,' . $subscription->id],
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:Active,Suspended,Pending,Provisioning,Failed',
            'next_due_date' => 'required|date_format:'.\App\Models\Setting::dateFormat(),
        ]);
        if ($subscription->site_type === 'redirect' && $request->filled('redirect_url') && $request->redirect_url !== $subscription->redirect_url) {
            $request->validate(['redirect_url' => Subscription::redirectRules($subscription->domain)]);
            $r = $this->runProvision($subscription->server, 'set-redirect', [$subscription->domain, $subscription->cp_user, $request->redirect_url]);
            if ($r['exit'] !== 0) {
                return back()->withInput()->with('error', __('The redirect could not be changed: :error', ['error' => substr($r['output'], 0, 200)]));
            }
            $subscription->update(['redirect_url' => $request->redirect_url]);
        }
        $due = \Illuminate\Support\Carbon::createFromFormat('!'.\App\Models\Setting::dateFormat(), $request->next_due_date);

        $oldUserId = (int) $subscription->user_id;
        $newUserId = (int) $request->user_id;

        // the site itself is suspended or brought back, not only the word in the list
        $error = match (true) {
            $request->status === $subscription->status => null,
            $request->status === 'Suspended' => Hosting::suspend($subscription),
            $request->status === 'Active' && $subscription->status === 'Suspended' => Hosting::unsuspend($subscription),
            $request->status === 'Active' => Hosting::adopt($subscription),
            default => null,
        };
        if ($error !== null) {
            return back()->withInput()->with('error', __('The server did not do it: :error', ['error' => $error]));
        }
        $subscription->update($request->only(['domain', 'user_id', 'plan_id', 'status']) + ['next_due_date' => $due]);

        // Propagate client change to CloudPanel's user_sites mapping so the site
        // shows up under the new client's CP account (and disappears from the old one).
        if ($oldUserId !== $newUserId) {
            try {
                $cc = new ClientController;
                $oldClient = $oldUserId ? User::find($oldUserId) : null;
                if ($oldClient && $oldClient->cp_username) {
                    $cc->unlinkSiteFromUser($subscription->server, $oldClient->cp_username, $subscription->domain);
                }
                $newClient = User::find($newUserId);
                if ($newClient && $newClient->cp_username) {
                    $cc->linkSiteToUser($subscription->server, $newClient->cp_username, $subscription->domain);
                }
            } catch (\Throwable $e) {
                Log::warning("Re-link CloudPanel user_sites failed for {$subscription->domain}: " . $e->getMessage());
            }
        }

        return redirect()->route('admin.subscriptions.index')->with('success', __('Subscription updated successfully.'));
    }

    public function create() {
        return view('admin.subscriptions.create', [
            'servers' => Server::where('is_active', true)->get(),
            'plans' => Plan::where('is_active', true)->get(),
            'users' => User::orderBy('name', 'asc')->get(),
            'vhostTemplates' => $this->vhostTemplates(),
            'phpVersions' => \App\Support\SiteOptions::get('php_versions'),
        ]);
    }

    public function store(Request $request) {
        // CloudPanel (clpctl db:add) rejeita underscores em nomes de DB/user
        $request->merge([
            'db_name' => $request->db_name ? strtolower(str_replace('_', '-', $request->db_name)) : $request->db_name,
            'db_user' => $request->db_user ? strtolower(str_replace('_', '-', $request->db_user)) : $request->db_user,
            'domain' => is_string($request->domain) ? strtolower(trim($request->domain)) : null,
            'site_user' => is_string($request->site_user) ? strtolower(trim($request->site_user)) : null,
        ]);
        $request->validate([
            'domain' => ['required', 'string', 'max:253', 'regex:/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD', 'unique:subscriptions,domain'],
            'site_user' => ['required', 'string', 'regex:/^[a-z][a-z0-9_-]{0,31}$/D', 'not_in:root,clp,mysql,www-data,nobody,daemon,bin,sys,admin,ubuntu,debian',
                \Illuminate\Validation\Rule::unique('subscriptions', 'cp_user')->where('server_id', $request->integer('server_id'))],
            'site_user_password' => ['required', 'string', 'min:8', 'max:72', 'regex:/^[\x21-\x2C\x2E-\x7E][\x20-\x7E]+$/D'],
            'site_type' => 'required|in:wordpress,php,nodejs,static,python,reverse-proxy,redirect',
            'redirect_url' => array_merge(['required_if:site_type,redirect'], Subscription::redirectRules(strtolower(trim((string) $request->domain)))),
            'vhost_template' => 'required_if:site_type,php|nullable|string',
            'php_version' => 'required_if:site_type,php,wordpress|nullable|string',
            'nodejs_version' => 'required_if:site_type,nodejs|nullable|in:' . implode(',', \App\Support\SiteOptions::get('nodejs_versions')),
            'python_version' => 'required_if:site_type,python|nullable|in:' . implode(',', \App\Support\SiteOptions::get('python_versions')),
            'app_port' => 'nullable|integer|between:1024,65535',
            'reverse_proxy_url' => array_merge(['required_if:site_type,reverse-proxy'], Subscription::proxyRules()),
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:plans,id',
            'server_id' => 'required|exists:servers,id',
            'wp_admin_user' => 'nullable|string|max:60',
            'wp_admin_password' => 'nullable|string|max:255',
            'db_name' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'db_user' => ['nullable', 'string', 'max:32', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'db_password' => 'nullable|string|max:72',
        ]);

        if (! \App\Support\Host::available(Server::find($request->server_id))) {
            return back()->withInput()->withErrors(['server_id' => \App\Support\Host::unavailable()]);
        }

        // a subdomain lives on the server its base domain points to
        $owner = Server::whereNotNull('base_domain')->get()->first(fn ($s) => $s->base_domain !== '' && str_ends_with(strtolower(trim($request->domain)), '.'.strtolower($s->base_domain)));
        if ($owner && (int) $owner->id !== (int) $request->server_id) {
            return back()->withInput()->withErrors(['server_id' => __(':domain subdomains are on the server :name. Select that server.', ['domain' => $owner->base_domain, 'name' => $owner->name])]);
        }

        // the administrator's own sites are not limited
        if (! User::find($request->user_id)->is_admin
            && $limit = Plan::find($request->plan_id)->limitMessage((int) $request->user_id, $request->site_type)) {
            return back()->withInput()->withErrors(['plan_id' => $limit]);
        }

        $domain     = $request->domain;
        $siteUser   = $request->site_user;
        try {
            // a site that is already on the server is brought in with Sync Hosts, never created again
            $taken = \App\Support\Host::taken(Server::find($request->server_id), $domain, $siteUser);
        } catch (\RuntimeException $e) {
            report($e);
            $taken = null; // asked again before the site is created
        }
        if ($taken) {
            return back()->withInput()->withErrors($taken === 'domain'
                ? ['domain' => __('CloudPanel already has a site with this domain. Use Sync Hosts to bring it in.')]
                : ['site_user' => __('CloudPanel already has a site with this user. Choose another name.')]);
        }
        $sitePass   = $request->site_user_password;
        $template   = $request->vhost_template;
        $phpVersion = $request->php_version;
        $installWp  = $request->has('install_wordpress');
        $siteType   = $request->input('site_type', 'php');
        $proxyUrl   = null;
        if ($siteType === 'wordpress') {
            $template = 'WordPress';
        } elseif ($siteType === 'php' && in_array($template, ['WordPress', 'WooCommerce'], true)) {
            $siteType = 'wordpress';
        } elseif ($siteType !== 'php') {
            $template = match ($siteType) {
                'static' => 'Static HTML',
                'nodejs' => 'Node.js ' . $request->nodejs_version,
                'python' => 'Python ' . $request->python_version,
                'reverse-proxy' => 'Reverse Proxy',
                'redirect' => 'Redirect',
            };
            // a redirect is a tiny PHP site: newest version, nothing to choose
            $phpVersion = $siteType === 'redirect' ? collect(\App\Support\SiteOptions::get('php_versions'))->sort('version_compare')->last() : null;
            $proxyUrl = $siteType === 'reverse-proxy' ? $request->reverse_proxy_url : null;
        }
        $isWp       = $siteType === 'wordpress';

        // Save subscription FIRST with status='Provisioning' so the background worker
        // has all the state it needs. Provisioning runs async to avoid Cloudflare's
        // 100s edge timeout (which was causing the 502 Bad Gateway on the form POST).
        // Save database details if create_database checkbox is selected or it is WordPress/WooCommerce
        $createDb   = ($request->has('create_database') || $isWp) && $siteType !== 'redirect';
        $dbName     = $createDb ? ($request->db_name ?: null) : null;
        $dbUser     = $createDb ? ($request->db_user ?: null) : null;
        $dbPass     = $createDb ? ($request->db_password ?: null) : null;

        try {
        $subscription = Subscription::create([
            'domain'         => $domain,
            'user_id'        => $request->user_id,
            'plan_id'        => $request->plan_id,
            'server_id'      => $request->server_id,
            'cp_user'        => $siteUser,
            'cp_password'    => $sitePass,
            'vhost_template' => $template,
            'php_version'    => $phpVersion,
            'site_type'      => $siteType,
            'redirect_url'   => $siteType === 'redirect' ? $request->redirect_url : null,
            'db_name'        => $dbName,
            'db_user'        => $dbUser,
            'db_password'    => $dbPass,
            'wp_user'        => ($installWp && $isWp) ? ($request->wp_admin_user ?? 'admin') : null,
            'wp_password'    => ($installWp && $isWp) ? ($request->wp_admin_password ?? $sitePass) : null,
            'status'         => 'Provisioning',
            'on_server'      => false,
            // same client, same plan: one bill, so one due date
            'next_due_date'  => Subscription::firstDue((int) $request->user_id, Plan::find($request->plan_id)),
        ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['domain' => __('This domain is already registered.')]); // a double click
        }

        $subscription->provisionInBackground($proxyUrl, in_array($siteType, ['nodejs', 'python'], true) ? $request->integer('app_port') ?: null : null);

        Log::info("Provisioning dispatched for {$domain} (subscription #{$subscription->id})");

        return redirect()
            ->route('admin.subscriptions.index')
            ->with('success', __('Host :domain is being created. Follow the progress below.', ['domain' => $domain]));
    }

    private function runProvision(?Server $server, string $action, array $args, bool $confirmYes = false): array {
        return Hosting::run($server, $action, $args, $confirmYes);
    }

    public function suspend(Subscription $subscription) {
        if (! \App\Support\Host::available($subscription->server)) { return back()->with('error', \App\Support\Host::unavailable()); }
        if (($error = Hosting::suspend($subscription)) !== null) {
            return back()->with('error', __('The server did not do it: :error', ['error' => $error]));
        }
        return redirect()->route('admin.subscriptions.index')->with('success', __('Domain :domain has been SUSPENDED.', ['domain' => $subscription->domain]));
    }

    public function unsuspend(Subscription $subscription) {
        if (! \App\Support\Host::available($subscription->server)) { return back()->with('error', \App\Support\Host::unavailable()); }
        if (($error = Hosting::unsuspend($subscription)) !== null) {
            return back()->with('error', __('The server did not do it: :error', ['error' => $error]));
        }
        return redirect()->route('admin.subscriptions.index')->with('success', __('Domain :domain has been ACTIVATED.', ['domain' => $subscription->domain]));
    }

    public function syncForm() {
        return view('admin.subscriptions.sync', [
            'managedCount' => Subscription::count(),
            'servers' => Server::where('is_active', true)->get(),
            'orphans' => $this->orphanSites(),
            'users' => User::orderByDesc('is_admin')->orderBy('name')->get(),
            'plans' => Plan::where('is_active', true)->get(),
        ]);
    }

    public function syncAction(Request $request) {
        $data = $request->validate([
            'sites' => 'required|array|min:1',
            'sites.*' => 'string',
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:plans,id',
        ], ['sites.required' => __('Select at least one host.')]);

        $count = $this->importOrphans($data['user_id'], $data['plan_id'], $data['sites']);

        return redirect()->route('admin.subscriptions.sync')
            ->with('success', __(':count hosts imported.', ['count' => $count]));
    }

    /** One click: bring in every orphan, under the administrator and a free plan when there is one. */
    public function syncAll(Request $request) {
        $admin = User::where('is_admin', true)->orderBy('id')->first();
        $plan = Plan::where('is_active', true)->orderByDesc('is_free')->orderBy('price_monthly')->orderBy('id')->first();
        if (! $admin || ! $plan) {
            return $request->expectsJson() ? response()->json(['count' => 0]) : back()->with('error', __('Create a hosting plan before syncing.'));
        }

        // the dashboard may be open twice: only one import at a time, or a site would be listed twice
        $count = (int) \Illuminate\Support\Facades\Cache::lock('import-orphans', 300)->get(fn () => $this->importOrphans($admin->id, $plan->id));

        if ($request->expectsJson()) {
            $this->pushClients();

            return response()->json(['count' => $count]);
        }

        return back()->with('success', $count
            ? __(':count hosts imported.', ['count' => $count])
            : __('Everything is already in sync with CloudPanel.'));
    }

    /** The other direction: clients of the panel that CloudPanel does not have yet, at most every 5 minutes. */
    private function pushClients(): void {
        if (! \Illuminate\Support\Facades\Cache::add('last_clients_sync', true, 300)) {
            return;
        }
        try {
            (new \App\Http\Controllers\Admin\ClientController)->syncAll();
        } catch (\Exception $e) {
            Log::error('Client sync failed: '.$e->getMessage());
        }
    }
    private function importOrphans(int|string $userId, int|string $planId, ?array $only = null): int {
        $count = 0;

        // only what a fresh scan still reports as orphan can be imported
        foreach ($this->orphanSites() as $site) {
            if ($only !== null && ! in_array($site['key'], $only, true)) continue;
            // the same domain on two servers, as during a move: only the first one
            if (Subscription::where('domain', $site['domain'])->exists()) continue;

            $details = in_array($site['type'], ['php', 'wordpress'], true)
                ? \App\Support\Host::details($site['server'], "/home/{$site['cp_user']}/htdocs/{$site['domain']}")
                : ['is_wp' => false];
            $isWp = $site['type'] === 'wordpress' || ! empty($details['is_wp']);

            $runs = (new Subscription)->runs($site['type'], $site['application'] ?? '', $site['version'] ?? '', $isWp);
            Subscription::create(($runs ?: ['site_type' => $site['type'], 'vhost_template' => 'Generic']) + [
                'domain' => $site['domain'],
                'cp_user' => $site['cp_user'],
                'db_name' => $details['db_name'] ?? null,
                'db_user' => $details['db_user'] ?? null,
                'db_password' => $details['db_pass'] ?? null,
                'server_id' => $site['server']->id,
                'user_id' => $userId,
                'plan_id' => $planId,
                'status' => 'Active',
                'next_due_date' => now()->addMonth(),
            ]);
            $count++;
        }

        return $count;
    }

    /** Sites that exist in CloudPanel but have no subscription in ClientSpace. */
    private function orphanSites(): array {
        $servers = Server::where('is_active', true)->get();
        $managed = array_flip(Subscription::pluck('domain')->map(fn ($d) => strtolower($d))->all());
        $own = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));
        $orphans = [];

        foreach ($servers as $server) {
            // a list given by a local add-on wins over asking CloudPanel
            $sites = config('clientspace.sites_override') ?? \App\Support\Host::sites($server);

            foreach ($sites as $site) {
                $domain = strtolower($site['domain']);
                // skip what is already managed, ClientSpace itself and the CloudPanel address
                if (isset($managed[$domain]) || $domain === $own || $site['cp_user'] === 'clp') continue;
                if (preg_match('#(127\.0\.0\.1|localhost):8443#', $site['proxy_url'])) continue;

                $orphans[$server->id.'|'.$domain] = $site + ['server' => $server, 'key' => $server->id.'|'.$domain];
            }
            if (config('clientspace.sites_override') !== null) break;
        }

        return array_values($orphans);
    }

    public function bulkDestroy(Request $request) {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        $subscriptions = Subscription::whereIn('id', $ids)->get();
        $count = 0;
        $failed = [];

        foreach ($subscriptions as $subscription) {
            if ($problem = Hosting::delete($subscription)) {
                $failed[] = "{$subscription->domain}: {$problem}";
                continue;
            }
            $subscription->delete();
            Notify::client($subscription->user, 'removed', ['domain' => $subscription->domain], route('dashboard'));
            $count++;
        }

        $back = redirect()->route('admin.subscriptions.index');
        if ($count) {
            $back->with('success', __(':count subscriptions and their CloudPanel sites have been permanently deleted.', ['count' => $count]));
        }

        return $failed ? $back->with('error', __('It did not work: :error', ['error' => implode('; ', $failed)])) : $back;
    }

    public function destroy(Subscription $subscription) {
        if ($problem = Hosting::delete($subscription)) {
            return redirect()->route('admin.subscriptions.index')
                ->with('error', __('It did not work: :error', ['error' => "{$subscription->domain}: {$problem}"]));
        }

        $subscription->delete();
        Notify::client($subscription->user, 'removed', ['domain' => $subscription->domain], route('dashboard'));

        return redirect()->route('admin.subscriptions.index')
            ->with('success', __('Subscription and CloudPanel site for :domain have been PERMANENTLY DELETED.', ['domain' => $subscription->domain]));
    }

    public function showAssign(Request $request) {
        $data = $request->only(['domain', 'cp_user', 'server_id']);
        return view('admin.subscriptions.create', array_merge($data, [
            'servers' => Server::where('is_active', true)->get(),
            'plans' => Plan::where('is_active', true)->get(),
            'users' => User::orderBy('name', 'asc')->get(),
            'vhostTemplates' => $this->vhostTemplates(),
            'phpVersions' => \App\Support\SiteOptions::get('php_versions'),
        ]));
    }

    public function getClientsByServer($serverId) {
        // any client can have a hosting on any server; their CloudPanel user is created there when needed
        $clients = User::orderBy('name', 'asc')->get(['id', 'name', 'email', 'cp_username', 'cp_password']);
        return response()->json($clients);
    }

    public function getServerDetails($serverId) {
        $server = Server::findOrFail($serverId);
        return response()->json(['base_domain' => $server->base_domain]);
    }

    /** value => label, for the template selects */
    private function vhostTemplates(): array
    {
        $names = \App\Support\SiteOptions::get('vhost_templates');

        return array_replace(array_combine($names, $names), ['Generic' => 'PHP (Generic)']);
    }
}
