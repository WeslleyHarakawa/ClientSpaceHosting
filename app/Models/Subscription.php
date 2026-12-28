<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Subscription extends Model {
    /** Runs the CloudPanel creation in the background; the output goes to storage/logs/provision_{id}.log. */
    public function provisionInBackground(?string $proxyUrl = null, ?int $appPort = null): void
    {
        // the CLI binary: under FPM, PHP_BINARY is php-fpm and cannot run scripts
        $command = sprintf(
            '%s %s subscription:provision %d%s%s >> %s 2>&1',
            escapeshellarg(PHP_BINDIR . '/php'),
            escapeshellarg(base_path('artisan')),
            $this->id,
            $proxyUrl ? ' --proxy-url=' . escapeshellarg($proxyUrl) : '',
            $appPort ? ' --app-port=' . $appPort : '',
            escapeshellarg(storage_path("logs/provision_{$this->id}.log"))
        );
        // setsid + nohup keep it alive after PHP-FPM ends the request
        exec('setsid nohup sh -c ' . escapeshellarg($command) . ' > /dev/null 2>&1 &');
    }

    /** Rule for the address a redirect points to; it must not send the domain back to itself. */
    public static function redirectRules(?string $domain): array
    {
        return ['nullable', 'max:255', 'url:http,https', 'regex:#^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?(/[A-Za-z0-9._~/%?\#&=+:@,;!-]*)?$#D',
            function ($attribute, $value, $fail) use ($domain) {
                $bare = fn ($host) => preg_replace('/^www\./', '', strtolower(trim((string) $host)));
                if ($domain && $bare(parse_url((string) $value, PHP_URL_HOST)) === $bare($domain)) {
                    $fail(__('The redirect cannot point to the same domain.'));
                }
            }];
    }

    /** Names of a shared domain that belong to whoever runs it: panels, mail and what certificates are checked with. */
    private const RESERVED = ['www', 'admin', 'administrator', 'root', 'cp', 'cpanel', 'cloudpanel', 'panel', 'host', 'hosting', 'server', 'mail', 'email',
        'webmail', 'smtp', 'imap', 'pop', 'pop3', 'mx', 'autodiscover', 'autoconfig', 'mta-sts', 'ftp', 'sftp', 'ssh', 'ns', 'ns1', 'ns2', 'ns3', 'ns4',
        'dns', 'api', 'app', 'login', 'account', 'accounts', 'secure', 'ssl', 'billing', 'pay', 'payment', 'payments', 'support', 'help', 'status',
        'postmaster', 'hostmaster', 'webmaster', 'abuse', 'security', 'localhost', 'wpad', 'isatap'];

    /** Domains a client may not order: the panel's own, reserved names of a base domain, and names under another client's site. */
    public static function reserved(string $domain, int $userId): bool
    {
        $own = array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), parse_url((string) config('clientspace.cloudpanel_url'), PHP_URL_HOST)]);
        $bases = array_map('strtolower', array_filter([...config('clientspace.base_domains'), ...Server::whereNotNull('base_domain')->pluck('base_domain')->all()]));
        if (in_array($domain, $own, true) || in_array($domain, $bases, true)) {
            return true;
        }
        foreach ($bases as $base) {
            if (str_ends_with($domain, '.'.$base)) {
                $labels = explode('.', substr($domain, 0, -strlen($base) - 1));
                if (in_array(end($labels), self::RESERVED, true)) {
                    return true;
                }
            }
        }
        $parents = [];
        for ($rest = $domain; ($dot = strpos($rest, '.')) !== false;) {
            $parents[] = $rest = substr($rest, $dot + 1);
        }

        return static::whereIn('domain', $parents)->where('user_id', '!=', $userId)->exists();
    }

    /** First due date: a paid plan is charged from its first day, together with what the client already has on it. */
    public static function firstDue(int $userId, Plan $plan): \Illuminate\Support\Carbon
    {
        $same = static::where('user_id', $userId)->where('plan_id', $plan->id)->min('next_due_date');
        if ($same) {
            return \Illuminate\Support\Carbon::parse($same);
        }

        return $plan->is_free || $plan->price_monthly <= 0 ? now()->addMonth() : today();
    }

    /** Rule for the target of a reverse proxy. A client reaches their own application or the internet, never what is private on the server. */
    public static function proxyRules(bool $client = false): array
    {
        return ['nullable', 'max:128', 'regex:#^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?(/[A-Za-z0-9._~/%-]*)?$#D',
            function ($attribute, $value, $fail) use ($client) {
                if (! $client) {
                    return;
                }
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                $port = (int) (parse_url((string) $value, PHP_URL_PORT) ?: (str_starts_with((string) $value, 'https') ? 443 : 80));
                if (in_array($host, ['127.0.0.1', 'localhost'], true)) {
                    // databases, caches and CloudPanel itself
                    $ok = $port >= 1024 && $port <= 65535 && ! in_array($port, [3306, 5432, 6081, 6082, 6379, 8080, 8443, 9200, 11211, 27017, 33060], true);
                } else {
                    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
                    $public = fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
                    $ok = $ips !== [] && count(array_filter($ips, $public)) === count($ips);
                }
                if (! $ok) {
                    $fail(__('This address cannot be used. Use http://127.0.0.1 with the port of your application, or a public address.'));
                }
            }];
    }

    protected $fillable = ['user_id', 'plan_id', 'server_id', 'domain', 'site_type', 'redirect_url', 'cp_user', 'cp_password', 'db_name', 'db_user', 'db_password', 'wp_user', 'wp_password', 'vhost_template', 'php_version', 'status', 'delete_requested', 'next_due_date', 'suspended_by', 'on_server', 'disk_files', 'disk_db', 'disk_at', 'root_directory', 'panel_user', 'panel_password'];
    protected $attributes = ['on_server' => true];
    protected $casts = ['on_server' => 'boolean', 'next_due_date' => 'date', 'disk_at' => 'datetime',
        'cp_password' => \App\Casts\Secret::class, 'db_password' => \App\Casts\Secret::class, 'panel_password' => \App\Casts\Secret::class];

    /**
     * What the site runs, from what CloudPanel says about it: the columns to save.
     * A redirect is a small PHP site to CloudPanel, and a WordPress made here stays one.
     */
    public function runs(string $type, string $application, string $version, bool $wordpress = false): array
    {
        if ($this->site_type === 'redirect') {
            return [];
        }
        $wordpress = $wordpress || in_array($application, ['WordPress', 'WooCommerce'], true) || ($type === 'php' && $this->site_type === 'wordpress');
        $application = $application === 'WooCommerce' || $this->vhost_template === 'WooCommerce' ? 'WooCommerce' : ($wordpress ? 'WordPress' : $application);

        return match ($type) {
            'php', 'wordpress' => ['site_type' => $wordpress ? 'wordpress' : 'php', 'vhost_template' => $application ?: 'Generic', 'php_version' => $version ?: $this->php_version],
            'nodejs' => ['site_type' => $type, 'vhost_template' => trim('Node.js '.$version), 'php_version' => null],
            'python' => ['site_type' => $type, 'vhost_template' => trim('Python '.$version), 'php_version' => null],
            'static' => ['site_type' => $type, 'vhost_template' => 'Static HTML', 'php_version' => null],
            'reverse-proxy' => ['site_type' => $type, 'vhost_template' => 'Reverse Proxy', 'php_version' => null],
            default => [],
        };
    }

    /** What the site runs, in words: "WordPress · PHP 8.4", "Node.js 22". Null when it is not known yet. */
    public function platform(): ?string
    {
        $name = $this->vhost_template === 'Generic' ? null : $this->vhost_template;

        return match ($this->site_type) {
            'redirect' => __('Redirect'),
            'static' => __('Static HTML'),
            'reverse-proxy' => __('Reverse Proxy'),
            'nodejs' => $name ?: 'Node.js',
            'python' => $name ?: 'Python',
            default => implode(' · ', array_filter([$name, $this->php_version ? 'PHP '.$this->php_version : null])) ?: ($this->site_type === 'php' ? 'PHP' : null),
        };
    }

    /** The login that opens this site in CloudPanel: of the client, or the one CloudPanel links to the site. @return array{0: ?string, 1: ?string} */
    public function panelLogin(): array
    {
        $client = $this->user;
        if ($this->panel_user && strtolower((string) $client?->cp_username) !== strtolower($this->panel_user)) {
            $client = User::where('cp_username', $this->panel_user)->first();
        }
        $name = $this->panel_user ?: $client?->cp_username;

        return $name ? [$name, $client?->cp_password ?: $this->panel_password] : [null, null];
    }

    /** The folder CloudPanel serves, inside htdocs: "example.com" or "example.com/public". */
    public function root(): string
    {
        return $this->root_directory ?: (string) $this->domain;
    }

    /** The same as platform(), in pieces, for the credentials document. @return array{platform: string, application: string, language: string, version: ?string} */
    public function stack(): array
    {
        $language = ['nodejs' => 'Node.js', 'python' => 'Python'][$this->site_type] ?? 'PHP';
        $application = in_array($this->site_type, ['redirect', 'static', 'reverse-proxy'], true) ? (string) $this->platform()
            : ($this->vhost_template && $this->vhost_template !== 'Generic' ? $this->vhost_template : $language);
        $version = $language === 'PHP' ? ($this->php_version ? 'PHP '.$this->php_version : null) : (preg_match('/\d/', $application) ? $application : null);

        return ['platform' => preg_replace('/\s+\d[\d.]*$/', '', $application), 'application' => $application, 'language' => $language, 'version' => $version];
    }

    /** Files and databases, in bytes; null until the first measurement. */
    public function disk(): ?int
    {
        return $this->disk_at ? (int) $this->disk_files + (int) $this->disk_db : null;
    }

    public function user() { return $this->belongsTo(User::class); }
    public function plan() { return $this->belongsTo(Plan::class); }
    public function server() { return $this->belongsTo(Server::class); }
}
