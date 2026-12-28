<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Server extends Model {
    protected $fillable = [
        'name', 'hostname_or_ip', 'base_domain', 'cloudflare_token', 'api_key', 'is_active',
        'ssh_user', 'ssh_password', 'ssh_port', 'install_status', 'install_log', 'is_default'
    ];
    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'ssh_password' => 'encrypted',
        'cloudflare_token' => \App\Casts\Secret::class,
        'disk_at' => 'datetime',
    ];
    /** Closed in this edition: a server that needs Pro, next to the one this panel runs on. */
    public function locked(): bool
    {
        // when no server is recognised as this one (its address changed), nothing is closed, so that it can be corrected
        return ! \App\Support\Host::available($this) && self::here() !== null;
    }

    /** The server this panel runs on. */
    public static function here(): ?self
    {
        return self::orderBy('id')->get()->first(fn ($server) => \App\Support\Host::isLocal($server));
    }

    /** A server that needs Pro is never the primary one: when Pro ends, the primary is the one of this panel again. */
    public static function keepPrimaryHere(): void
    {
        if (\App\Support\Host::$remote === null && self::where('is_default', true)->get()->contains(fn ($server) => $server->locked())) {
            self::query()->update(['is_default' => false]);
            self::here()->update(['is_default' => true]);
        }
    }

    /** How full its disk is, in %; null until the first measurement. */
    public function diskPercent(): ?int
    {
        return \App\Support\Disk::percent((int) $this->disk_used, $this->disk_total);
    }

    /** Where its CloudPanel opens: the address of the installation for this server, port 8443 for the others. */
    public function panelUrl(): string
    {
        $own = config('clientspace.cloudpanel_url');

        return \App\Support\Host::isLocal($this) && ! str_contains($own, '127.0.0.1') ? $own : "https://{$this->hostname_or_ip}:8443";
    }

    /** The server's own Cloudflare token, otherwise the one saved in Settings. */
    public function dnsToken(): string
    {
        return (string) ($this->cloudflare_token ?: Setting::get('cloudflare_token', ''));
    }

    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function clients() { return $this->hasMany(User::class); }
}
