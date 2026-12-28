<?php
namespace App\Http\Controllers;
use App\Models\Server;
use Illuminate\Http\Request;

class ServerController extends Controller {
    public function index() { return view('admin.servers.index', ['servers' => Server::withCount(['subscriptions', 'clients'])->get()]); }

    /** This edition manages the server the panel runs on; the Pro module adds the others. */
    private function upgrade() {
        if (\App\Support\License::opens('admin.pro.servers.create')) {
            return redirect()->route('admin.pro.servers.create');
        }

        return Server::count() === 0 ? null
            : redirect()->route('admin.settings.license')->with('error', __('More than one server is part of ClientSpace Pro.'));
    }

    public function create() { return $this->upgrade() ?? view('admin.servers.create'); }

    public function store(Request $request) {
        if ($upgrade = $this->upgrade()) {
            return $upgrade;
        }
        $data = $request->validate(['name' => 'required|string|max:255', 'base_domain' => 'nullable|string|max:255', 'cloudflare_token' => 'nullable|string|max:200']);
        $server = Server::create($data + ['hostname_or_ip' => config('clientspace.server_ip') ?: '127.0.0.1', 'install_status' => 'completed', 'is_default' => true]);
        if ($request->has('setup_cloudflare') && $server->base_domain && $server->dnsToken() !== '') {
            $this->setupCloudflareWildcard($server->base_domain, \App\Support\ServerCheck::ip($server), $server->dnsToken());
        }

        return redirect()->route('admin.servers.index')->with('success', __('Server added.'))->with('sync_now', true);
    }
    public function edit(Server $server) { return view('admin.servers.edit', compact('server')); }
    public function update(Request $request, Server $server) {
        $data = $request->validate(['name' => 'sometimes|required|string|max:255', 'base_domain' => 'nullable|string|max:255', 'cloudflare_token' => 'nullable|string|max:200',
            'ssh_port' => 'nullable|integer|between:1,65535', 'ssh_password' => 'nullable|string|max:255',
            'ssh_user' => 'nullable|in:root', 'hostname_or_ip' => ['sometimes', 'required', 'regex:/^[A-Za-z0-9][A-Za-z0-9.:-]*$/']],
            ['ssh_user.in' => __('The SSH user must be root: CloudPanel commands only run as root. A site user cannot be used.')]);
        // the server of this panel cannot be pointed at another one: that is what Pro is for
        if (isset($data['hostname_or_ip']) && \App\Support\Host::isLocal($server) && ! \App\Support\Host::available(new Server(['hostname_or_ip' => $data['hostname_or_ip']]))) {
            return back()->withInput()->withErrors(['hostname_or_ip' => \App\Support\Host::unavailable()]);
        }
        // an empty password box keeps what is saved
        if (! $request->filled('ssh_password')) {
            unset($data['ssh_password']);
        }
        $server->update($data);

        if (! \App\Support\Host::isLocal($server) && $server->install_status === 'completed') {
            try {
                if (! \App\Support\Host::$remote) {
                    throw new \RuntimeException(\App\Support\Host::unavailable());
                }
                \App\Support\Host::$remote::reconnect($server, $request->input('ssh_password'));
            } catch (\Exception $e) {
                return redirect()->route('admin.servers.index')->with('error', e($e->getMessage()));
            }

            return redirect()->route('admin.servers.index')->with('success', __('Server updated and connection checked.'))->with('sync_now', true);
        }

        return redirect()->route('admin.servers.index')->with('success', __('Server updated.'));
    }
    public function destroy(Request $request, Server $server) {
        if ($server->locked()) {
            return $this->forget($request, $server);
        }
        if ($count = $server->subscriptions()->count()) {
            return back()->with('error', __('This server still has :count sites. Delete them first.', ['count' => $count]));
        }
        // plans that pointed here go back to the primary server
        \App\Models\Plan::where('server_id', $server->id)->update(['server_id' => null]);
        $server->delete();
        return redirect()->route('admin.servers.index')->with('success', __('Server deleted.'));
    }

    /** Takes a server that needs Pro out of the panel with the records of its sites. Nothing runs on that server. */
    private function forget(Request $request, Server $server) {
        if (trim((string) $request->input('confirm_name')) !== trim($server->name)) {
            return redirect()->route('admin.servers.show', ['server' => $server, 'remove' => 1])->with('error', __('The name does not match. Nothing was removed.'));
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($server) {
            $server->subscriptions()->delete();
            \App\Models\Plan::where('server_id', $server->id)->update(['server_id' => null]);
            $server->delete();
        });

        return redirect()->route('admin.servers.index')->with('success', __('The access to :server was removed from this panel. Its hostings and sites were not touched.', ['server' => $server->name]));
    }

    private function setupCloudflareWildcard($domain, $ip, $token) {
        try {
            \App\Support\Cloudflare::createWildcard($token, $domain, gethostbyname($ip));
        } catch (\Exception $e) {
            session()->flash('error', e($e->getMessage()));
        }
    }

    /** Domains a token can see, for the Add Server form. */
    public function zones(Request $request) {
        $request->validate(['token' => 'nullable|string|max:200']);
        $token = (string) ($request->token ?: \App\Models\Setting::get('cloudflare_token', ''));
        try {
            return response()->json(['zones' => array_keys(\App\Support\Cloudflare::zones($token))]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function test(Server $server) {
        return redirect()->route('admin.servers.edit', $server)->with('checks', \App\Support\ServerCheck::run($server));
    }

    public function wildcard(Server $server) {
        if ($server->dnsToken() !== '' && $server->base_domain) {
            $this->setupCloudflareWildcard($server->base_domain, \App\Support\ServerCheck::ip($server), $server->dnsToken());
        }

        return $this->test($server);
    }

    public function makeDefault(Server $server) {
        if (! \App\Support\Host::available($server)) { return back()->with('error', \App\Support\Host::unavailable()); }
        Server::query()->update(['is_default' => false]);
        $server->update(['is_default' => true]);
        return back()->with('success', __('Server :name set as primary/default.', ['name' => $server->name]));
    }

    public function show(Server $server) {
        $server->loadCount('subscriptions');
        $subscriptions = $server->subscriptions()->with(['user', 'plan'])->get();
        
        // Clients directly assigned to this server or having a subscription on this server
        $clients = \App\Models\User::where('server_id', $server->id)
            ->orWhere(function ($query) use ($subscriptions) {
                $query->whereIn('id', $subscriptions->pluck('user_id')->filter());
            })
            ->get();

        return view('admin.servers.show', compact('server', 'subscriptions', 'clients'));
    }
}
