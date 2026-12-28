<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Server;

class ClientController extends Controller {

    /** The optional fields of a client. */
    private const DETAILS = ['company' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:255',
        'city' => 'nullable|string|max:120', 'state' => 'nullable|string|max:120', 'zip' => 'nullable|string|max:20', 'country' => 'nullable|string|max:2'];

    public function index() {
        return view('admin.clients.index', ['clients' => User::withCount('subscriptions')->get()]);
    }

    public function create() {
        return view('admin.clients.create', [
            'servers' => Server::where('is_active', true)->get()
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'first_name'  => 'required|string|max:255',
            'last_name'   => 'required|string|max:255',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|string|min:8',
            'cp_username' => 'required|string|max:64|regex:/^[a-z0-9_-]+$/|unique:users,cp_username',
            'cp_password' => 'nullable|string|min:8|max:72',
            'server_id'   => 'required|exists:servers,id',
        ] + self::DETAILS);

        $cpUsername = strtolower($request->cp_username);
        $cpPassword = $request->cp_password ?: Str::random(12) . 'A1!';

        $server = Server::find($request->server_id);
        if ($server) {
            $checkSql = "SELECT count(*) FROM user WHERE user_name = '" . str_replace("'", "''", $cpUsername) . "';";
            $res = trim($this->runSqlite($server, $checkSql));
            if ($res !== '' && intval($res) > 0) {
                return back()->withErrors(['cp_username' => __('The CloudPanel username already exists on the selected server.')])->withInput();
            }
        }

        $user = User::create([
            'name'        => $request->first_name . ' ' . $request->last_name,
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'email'       => $request->email,
            'company'     => $request->company,
            'phone'       => $request->phone,
            'address'     => $request->address,
            'city'        => $request->city,
            'state'       => $request->state,
            'zip'         => $request->zip,
            'country'     => $request->country ?? 'PT',
            'password'    => Hash::make($request->password),
            'cp_username' => $cpUsername,
            'cp_password' => $cpPassword,
            'server_id'   => $request->server_id,
        ]);

        \App\Support\Notify::client($user, 'welcome', ['email' => $user->email], route('login'), "user:{$user->id}:welcome");

        // Create CloudPanel user (directly in SQLite — clpctl user:add requires a site)
        $cpHash = password_hash($cpPassword, PASSWORD_BCRYPT, ['cost' => 13]);
        $server = Server::find($request->server_id);
        $this->createCloudPanelUser($server, $cpUsername, $request->first_name, $request->last_name, $request->email, $cpHash);

        return redirect()->route('admin.clients.index')
            ->with('success', __('Client :name created. CloudPanel login: <strong>:user</strong> / <strong>:password</strong>', ['name' => e($user->name), 'user' => e($cpUsername), 'password' => e($cpPassword)]));
    }

    public function createCloudPanelUser(Server $server, string $username, string $firstName, string $lastName, string $email, string $hashedPw): void {
        $u  = str_replace("'", "''", $username);
        $fn = str_replace("'", "''", $firstName);
        $ln = str_replace("'", "''", $lastName);
        $em = str_replace("'", "''", $email);
        $pw = str_replace("'", "''", $hashedPw);

        // CloudPanel has a UNIQUE INDEX on user.mfa_secret. Using '' collides as soon
        // as a second user is added that way, so generate a random 16-char secret
        // (matches the format CloudPanel itself uses).
        $mfaSecret = strtoupper(substr(bin2hex(random_bytes(16)), 0, 16));

        $sql = "INSERT OR IGNORE INTO user (timezone_id, created_at, updated_at, user_name, first_name, last_name, email, password, role, mfa, mfa_secret, status) "
             . "VALUES (419, datetime('now'), datetime('now'), '{$u}', '{$fn}', '{$ln}', '{$em}', '{$pw}', 'ROLE_USER', 0, '{$mfaSecret}', 1);";

        $this->runSqlite($server, $sql);
    }

    public function linkSiteToUser(Server $server, string $cpUsername, string $domainName): void {
        $u = str_replace("'", "''", $cpUsername);
        $d = str_replace("'", "''", $domainName);

        $sql = "INSERT OR IGNORE INTO user_sites (user_id, site_id) "
             . "SELECT u.id, s.id FROM user u JOIN site s "
             . "WHERE u.user_name='{$u}' AND s.domain_name='{$d}';";

        $this->runSqlite($server, $sql);
    }

    public function unlinkSiteFromUser(Server $server, string $cpUsername, string $domainName): void {
        $u = str_replace("'", "''", $cpUsername);
        $d = str_replace("'", "''", $domainName);

        $sql = "DELETE FROM user_sites "
             . "WHERE user_id=(SELECT id FROM user WHERE user_name='{$u}') "
             . "AND site_id=(SELECT id FROM site WHERE domain_name='{$d}');";

        $this->runSqlite($server, $sql);
    }

    /**
     * JSON search endpoint used by the Choices.js dropdowns when editing/creating
     * subscriptions. Returns up to 20 users matching name, email or cp_username.
     */
    public function search(Request $request) {
        $q = trim((string) $request->input('q', ''));
        $query = User::query()->orderBy('name')->limit(20);
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('name', 'like', $like)
                  ->orWhere('email', 'like', $like)
                  ->orWhere('cp_username', 'like', $like);
            });
        }
        return response()->json(
            $query->get(['id', 'name', 'email', 'cp_username'])
        );
    }

    /**
     * AJAX endpoint to quickly create a new client from the subscription form.
     * Returns the newly created user as JSON so it can be added to the dropdown.
     */
    public function storeAjax(Request $request) {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        \App\Support\Notify::client($user, 'welcome', ['email' => $user->email], route('login'), "user:{$user->id}:welcome");

        return response()->json([
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
        ], 201);
    }

    public function runSqlite(Server $server, string $sql): string {
        $b64 = base64_encode(rtrim($sql, ";\n") . ";\n");

        return (string) shell_exec('echo ' . escapeshellarg($b64) . ' | ' . \App\Support\Host::command($server, 'cp-sql') . ' 2>&1');
    }

    public function syncAll(): void {
        $servers = Server::where('is_active', true)->get();
        foreach ($servers as $server) {
            $clients = User::whereNotNull('cp_username')
                           ->where('cp_username', '<>', '')
                           ->where('server_id', $server->id)
                           // without a password there is nothing to set there, and an empty one must never be
                           ->whereNotNull('cp_password')->where('cp_password', '<>', '')
                           ->get();
            
            if ($clients->isEmpty()) {
                continue;
            }
            
            // Query users in CloudPanel
            $output = $this->runSqlite($server, "SELECT id || '|' || user_name || '|' || email || '|' || password FROM user;");
            $lines = explode("\n", $output);
            $sqliteUsers = [];
            foreach ($lines as $line) {
                $parts = explode("|", trim($line));
                if (count($parts) >= 4) {
                    $sqliteUsers[$parts[1]] = [
                        'id' => $parts[0],
                        'email' => $parts[2],
                        'password_hash' => $parts[3],
                    ];
                }
            }
            
            foreach ($clients as $client) {
                $username = strtolower($client->cp_username);
                $firstName = $client->first_name ?: ($client->name ? explode(' ', $client->name)[0] : 'Client');
                $lastName = $client->last_name ?: ($client->name ? (explode(' ', $client->name)[1] ?? 'User') : 'Account');
                
                if (!isset($sqliteUsers[$username])) {
                    // Create missing CloudPanel user
                    $cpHash = password_hash($client->cp_password, PASSWORD_BCRYPT, ['cost' => 13]);
                    $this->createCloudPanelUser($server, $username, $firstName, $lastName, $client->email, $cpHash);
                } else {
                    // Sync changed password or email
                    $dbUser = $sqliteUsers[$username];
                    
                    $pwMatches = false;
                    try {
                        $pwMatches = password_verify($client->cp_password, $dbUser['password_hash']);
                    } catch (\Exception $e) {}
                    
                    if (!$pwMatches) {
                        $newHash = password_hash($client->cp_password, PASSWORD_BCRYPT, ['cost' => 13]);
                        $escapedHash = str_replace("'", "''", $newHash);
                        $this->runSqlite($server, "UPDATE user SET password='{$escapedHash}', updated_at=datetime('now') WHERE user_name='{$username}' AND role='ROLE_USER';");
                    }
                    
                    if ($dbUser['email'] !== $client->email) {
                        $escapedEmail = str_replace("'", "''", (string) $client->email);
                        $this->runSqlite($server, "UPDATE user SET email='{$escapedEmail}', updated_at=datetime('now') WHERE user_name='{$username}' AND role='ROLE_USER';");
                    }
                }
                
                // Sync site association
                $subs = \App\Models\Subscription::where('user_id', $client->id)
                                                ->where('server_id', $server->id)
                                                ->where('status', 'Active')
                                                ->get();
                foreach ($subs as $sub) {
                    $this->linkSiteToUser($server, $username, $sub->domain);
                }
            }
        }
    }

    public function show(User $client) {
        $client->load('subscriptions.plan', 'subscriptions.server');
        return view('admin.clients.show', compact('client'));
    }

    public function edit(User $client) {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, User $client) {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email,'.$client->id,
            'password'   => 'nullable|string|min:8',
        ] + self::DETAILS);

        $data = [
            'name'       => $request->first_name . ' ' . $request->last_name,
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'company'    => $request->company,
            'phone'      => $request->phone,
            'address'    => $request->address,
            'city'       => $request->city,
            'state'      => $request->state,
            'zip'        => $request->zip,
            'country'    => $request->country,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $client->update($data);
        return redirect()->route('admin.clients.index')->with('success', __('Client updated successfully.'));
    }

    public function destroy(User $client) {
        if ($client->is_admin) {
            return redirect()->route('admin.clients.index')->with('error', __('Administrators cannot be deleted.'));
        }
        if ($failed = $this->remove($client)) {
            return redirect()->route('admin.clients.index')->with('error', e(__('It did not work: :error', ['error' => $failed])));
        }
        return redirect()->route('admin.clients.index')->with('success', __('Client and all their hosts deleted successfully.'));
    }

    public function bulkDestroy(Request $request) {
        $ids = $request->ids;
        if (!$ids || !is_array($ids)) {
            return redirect()->route('admin.clients.index')->with('error', __('No clients selected.'));
        }
        $ids = array_diff($ids, User::where('is_admin', true)->pluck('id')->all());
        if (empty($ids)) {
            return redirect()->route('admin.clients.index')->with('error', __('Administrators cannot be deleted.'));
        }
        $clients = User::whereIn('id', $ids)->with('subscriptions')->get();
        $failed = [];
        foreach ($clients as $client) {
            if ($problem = $this->remove($client)) {
                $failed[] = $problem;
            }
        }
        if ($failed) {
            return redirect()->route('admin.clients.index')->with('error', e(__('It did not work: :error', ['error' => implode(' · ', $failed)])));
        }
        return redirect()->route('admin.clients.index')->with('success', __(':count clients and their hosts deleted successfully.', ['count' => count($ids)]));
    }

    /** Deletes the client and the sites; a site the server refuses to delete keeps the client. Null, or the reason. */
    private function remove(User $client): ?string {
        foreach ($client->subscriptions as $sub) {
            if ($problem = \App\Support\Hosting::delete($sub)) {
                return "{$sub->domain}: {$problem}";
            }
            $sub->delete();
        }
        $server = $client->cp_username && $client->server_id ? Server::find($client->server_id) : null;
        if ($server) {
            $u = str_replace("'", "''", (string) $client->cp_username);
            $this->runSqlite($server, "DELETE FROM user_sites WHERE user_id=(SELECT id FROM user WHERE user_name='{$u}');"
                ."DELETE FROM user WHERE user_name='{$u}' AND role='ROLE_USER';");
        }
        $client->delete();

        return null;
    }
}
