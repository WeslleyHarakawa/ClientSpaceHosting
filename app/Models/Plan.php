<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Plan extends Model {
    protected $fillable = ['name', 'description', 'price_monthly', 'price_yearly', 'cp_vhost_template', 'is_free', 'is_active', 'allowed_site_types', 'allowed_php_versions', 'allowed_vhost_templates', 'max_sites', 'max_redirects', 'disk_gb', 'server_id'];
    protected $casts = [
        'is_free' => 'boolean',
        'is_active' => 'boolean',
        'allowed_site_types' => 'array',
        'allowed_php_versions' => 'array',
        'allowed_vhost_templates' => 'array',
    ];
    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function server() { return $this->belongsTo(Server::class); }

    /** @return string[] PHP versions a client of this plan can choose, the default first */
    public function phpVersions(): array
    {
        return array_values($this->allowed_php_versions ?: \App\Support\SiteOptions::get('php_versions')) ?: ['8.4'];
    }

    /** Where a new hosting of this plan is created: its server, or the primary one when it has none. */
    public function targetServer(): ?Server
    {
        if ($this->server_id && $this->server) {
            return $this->server->is_active ? $this->server : null;
        }

        Server::keepPrimaryHere();

        return Server::where('is_active', true)->where('is_default', true)->first() ?: Server::where('is_active', true)->first();
    }

    /** Domain free subdomains of this plan live under. */
    public function baseDomain(): ?string
    {
        return ($this->server_id ? $this->server?->base_domain : (config('clientspace.base_domains')[0] ?? null)) ?: null;
    }

    /** Where the sites go when this plan is deleted: a free plan that hosts sites, else any other plan. */
    public function heir(): ?self
    {
        return static::where('id', '!=', $this->id)
            ->orderByDesc('is_active')
            ->orderByDesc('is_free')
            ->orderByRaw('max_sites = 0')          // not a redirect-only plan
            ->orderByRaw('max_sites is not null')  // unlimited first
            ->orderBy('price_monthly')->orderBy('id')
            ->first();
    }

    /** Sites (or redirects) this client already has on the plan. */
    public function usedBy(int $userId, bool $redirects = false): int
    {
        $query = $this->subscriptions()->where('user_id', $userId);

        return $redirects
            ? $query->where('site_type', 'redirect')->count()
            : $query->where(fn ($q) => $q->whereNull('site_type')->orWhere('site_type', '!=', 'redirect'))->count();
    }

    /** Why this client cannot add one more, or null when they can. */
    public function limitMessage(int $userId, ?string $siteType): ?string
    {
        $redirects = $siteType === 'redirect';
        $max = $redirects ? $this->max_redirects : $this->max_sites;
        if ($max === null || $this->usedBy($userId, $redirects) < $max) {
            return $redirects || ! \App\Support\Disk::$plans ? null : \App\Support\Disk::$plans::full($this, $userId);
        }

        return $redirects
            ? __('The plan :plan allows :max redirects and they are all in use.', ['plan' => $this->name, 'max' => $max])
            : __('The plan :plan allows :max sites and they are all in use.', ['plan' => $this->name, 'max' => $max]);
    }

    /** Disk space of the plan in bytes; null is unlimited, as every plan is without Pro. */
    public function diskLimit(): ?int
    {
        return \App\Support\Disk::$plans ? \App\Support\Disk::$plans::limit($this) : null;
    }

    public function allowsRedirects(): bool
    {
        return $this->max_redirects !== 0
            && ($this->max_redirects > 0 || in_array('redirect', $this->allowed_site_types ?? [], true));
    }
}
