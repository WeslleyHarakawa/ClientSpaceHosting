@extends('layouts.admin')
@section('header', __('Create New Host'))
@section('content')

@php
    // a prefilled domain under one of our base domains opens in "subdomain" mode
    $prefill = old('domain', $domain ?? '');
    $bases = collect(config('clientspace.base_domains'))->merge($servers->pluck('base_domain'))->filter()->unique()->values();
    $defaultMode = $bases->isEmpty() ? 'custom' : 'subdomain';
    $defaultPrefix = '';
    $defaultBase = $bases->first() ?? '';
    $defaultCustom = '';
    if ($prefill !== '') {
        $match = $bases->first(fn ($b) => str_ends_with($prefill, '.'.$b));
        if ($match) {
            $defaultMode = 'subdomain';
            $defaultBase = $match;
            $defaultPrefix = substr($prefill, 0, -strlen('.'.$match));
        } else {
            $defaultMode = 'custom';
            $defaultCustom = $prefill;
        }
    }
    $oldSiteUser = old('site_user', $cp_user ?? '');
    $oldSitePass = old('site_user_password', '');
    $dateFormat = \App\Models\Setting::get('date_format', 'Y-m-d');
@endphp

<div x-data="subscriptionForm()">
    @if($errors->any())
        <div class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">
            @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Left Column: Form (7/12 width) -->
        <div class="lg:col-span-7">
            <form action="{{ route('admin.subscriptions.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- Site Configuration -->
                <h3 class="text-lg font-bold text-white border-b border-gray-800 pb-2">{{ __('🌐 Site Configuration') }}</h3>

                <div>
                    <label class="block text-sm text-gray-400 mb-1">{{ __('Domain Name *') }}</label>

                    <div class="inline-flex bg-gray-800 border border-gray-700 rounded-lg p-1 mb-3">
                        <button type="button"
                                @click="mode = 'subdomain'"
                                :class="mode === 'subdomain' ? 'bg-blue-600 text-white shadow' : 'text-gray-400 hover:text-white'"
                                class="px-3 py-1.5 rounded-md text-xs font-medium transition">
                            {{ __('🌐 Subdomain') }}
                        </button>
                        <button type="button"
                                @click="mode = 'custom'"
                                :class="mode === 'custom' ? 'bg-blue-600 text-white shadow' : 'text-gray-400 hover:text-white'"
                                class="px-3 py-1.5 rounded-md text-xs font-medium transition">
                            {{ __('🔗 My own domain') }}
                        </button>
                    </div>

                    <!-- Subdomain mode: prefix + base zone -->
                    <div x-show="mode === 'subdomain'" class="flex">
                        <input type="text" x-model="subPrefix"
                               @input="subPrefix = subPrefix.toLowerCase().replace(/[^a-z0-9-]/g, '')"
                               class="flex-1 min-w-0 bg-gray-800 border border-gray-700 text-white rounded-l-lg px-4 py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500"
                               placeholder="myname"
                               :required="mode === 'subdomain'">
                        <select x-model="baseDomain" id="base_domain_pick"
                                class="bg-gray-700 border border-l-0 border-gray-700 text-white rounded-r-lg px-3 py-2.5 text-sm focus:ring-blue-500">
                            @foreach($bases as $b)
                            <option value="{{ $b }}">.{{ $b }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Custom domain mode -->
                    <div x-show="mode === 'custom'">
                        <input type="text" x-model="customDomain"
                               class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500"
                               placeholder="example.com"
                               :required="mode === 'custom'">
                        <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                            {{ __('📌 Make sure your domain\'s') }} <strong class="text-gray-400">{{ __('A record') }}</strong> {{ __('already points to your hosting server\'s IP, otherwise the Let\'s Encrypt SSL step will fail.') }}
                        </p>
                    </div>

                    <!-- Live preview + hidden submit field -->
                    <p class="text-xs text-gray-500 mt-2">
                        {{ __('Will be created as:') }}
                        <code class="text-blue-300 bg-gray-900 px-2 py-0.5 rounded ml-1" x-text="domain || '—'"></code>
                    </p>
                    <input type="hidden" name="domain" :value="domain">
                </div>

                <div>
                    <label class="block text-sm text-gray-400 mb-2">{{ __('Site Type *') }}</label>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                        @foreach(['wordpress' => 'WordPress', 'php' => 'PHP Site', 'nodejs' => 'Node.js', 'static' => 'Static HTML', 'python' => 'Python', 'reverse-proxy' => 'Reverse Proxy', 'redirect' => 'Redirect'] as $type => $typeName)
                        <label class="px-3 py-3 rounded-lg border text-sm text-center cursor-pointer transition"
                               :class="siteType === '{{ $type }}' ? 'border-blue-500 bg-blue-900/20 text-blue-300' : 'border-gray-700 bg-gray-800/50 text-gray-400'">
                            <input type="radio" name="site_type" value="{{ $type }}" x-model="siteType" class="hidden">
                            {{ __($typeName) }}
                        </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div x-show="siteType === 'php'">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('VHost Template *') }}</label>
                        <select name="vhost_template" x-model="template" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                            @foreach($vhostTemplates as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="siteType === 'php' || siteType === 'wordpress'">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('PHP Version *') }}</label>
                        <select name="php_version" x-model="phpVersion" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                            @foreach($phpVersions as $v)
                                <option value="{{ $v }}">PHP {{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="siteType === 'nodejs'">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Node.js Version') }}</label>
                        <select name="nodejs_version" x-model="nodeVersion" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                            @foreach(\App\Support\SiteOptions::get('nodejs_versions') as $v)
                                <option value="{{ $v }}">Node.js {{ $v }} LTS</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="siteType === 'python'">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Python Version') }}</label>
                        <select name="python_version" x-model="pythonVersion" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                            @foreach(\App\Support\SiteOptions::get('python_versions') as $v)
                                <option value="{{ $v }}">Python {{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="siteType === 'nodejs' || siteType === 'python'">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('App Port') }}</label>
                        <input type="number" name="app_port" min="1024" max="65535" value="{{ old('app_port') }}" :placeholder="siteType === 'python' ? '8000' : '3000'" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                    </div>
                    <div x-show="siteType === 'redirect'" class="col-span-2">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Redirect to') }}</label>
                        <input type="url" name="redirect_url" value="{{ old('redirect_url') }}" :required="siteType === 'redirect'" placeholder="https://shop.example.com/" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                        <p class="text-xs text-gray-500 mt-1.5">{{ __('Everyone who opens the domain above is sent to this address. The domain must point to your server.') }}</p>
                    </div>
                    <div x-show="siteType === 'reverse-proxy'" class="col-span-2">
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Proxy URL') }}</label>
                        <input type="url" name="reverse_proxy_url" value="{{ old('reverse_proxy_url') }}" :required="siteType === 'reverse-proxy'" placeholder="http://127.0.0.1:3000" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                    </div>
                </div>

                <!-- Site User Credentials -->
                <h3 class="text-lg font-bold text-white border-b border-gray-800 pb-2 pt-2">{{ __('🔐 Site User Credentials') }}</h3>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">
                            {{ __('Site User (SSH/FTP) *') }}
                            <span x-show="!userEdited" class="text-xs text-gray-500 font-normal">{{ __('— auto from domain') }}</span>
                        </label>
                        <input type="text" name="site_user"
                               x-model="siteUser"
                               @input="userEdited = true; siteUser = siteUser.toLowerCase().replace(/[^a-z0-9-_]/g, '').slice(0, 32)"
                               class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"
                               placeholder="johndoe" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">
                            {{ __('Site User Password *') }}
                            <span x-show="!passEdited" class="text-xs text-gray-500 font-normal">{{ __('— auto-suggested') }}</span>
                        </label>
                        <input type="text" name="site_user_password"
                               x-model="sitePass"
                               @input="passEdited = true"
                               class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"
                               placeholder="StrongP@ss123!" required>
                    </div>
                </div>

                <!-- Database Options -->
                <div class="border-t border-gray-800 pt-4">
                    <h3 class="text-lg font-bold text-white border-b border-gray-800 pb-2 flex items-center justify-between">
                        <span>{{ __('🗄️ Database Configuration') }}</span>
                        <label x-show="planSupportsDb" class="flex items-center gap-2 cursor-pointer font-normal text-sm text-gray-400">
                            <input type="checkbox" name="create_database" x-model="createDb" value="1" class="rounded bg-gray-700 border-gray-600 text-blue-600 focus:ring-blue-500">
                            <span>{{ __('Create Database') }}</span>
                        </label>
                        <span x-show="!planSupportsDb" class="text-xs text-rose-400 font-bold bg-rose-950/30 border border-rose-900 px-2 py-0.5 rounded uppercase tracking-wider">{{ __('Static Plan (No DB)') }}</span>
                    </h3>
                    
                    <div class="grid grid-cols-3 gap-4 mt-4" x-show="planSupportsDb && createDb" x-transition>
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('Database Name *') }}</label>
                            <input type="text" name="db_name" x-model="dbName" @input="dbName = dbName.toLowerCase().replace(/[^a-z0-9-]/g, '-'); dbUser = dbName + 'usr'" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('Database User *') }}</label>
                            <input type="text" name="db_user" x-model="dbUser" @input="dbUser = dbUser.toLowerCase().replace(/[^a-z0-9-]/g, '-')" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('Database Password *') }}</label>
                            <input type="password" autocomplete="new-password" name="db_password" x-model="dbPass" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono">
                        </div>
                    </div>
                </div>

                <!-- WordPress Options (shown only for WP/Woo templates) -->
                <div x-show="siteType === 'wordpress' || (siteType === 'php' && (template === 'WordPress' || template === 'WooCommerce'))">
                    <h3 class="text-lg font-bold text-white border-b border-gray-800 pb-2 pt-2">{{ __('📝 WordPress Installation') }}</h3>

                    <div class="mt-4 mb-4">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="install_wordpress" value="1" checked class="rounded bg-gray-700 border-gray-600 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-gray-300">{{ __('Automatically install WordPress via WP-CLI') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('WP Site Title') }}</label>
                            <input type="text" name="wp_site_title" value="{{ old('wp_site_title') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="{{ __('My Awesome Site') }}">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('WP Admin Email') }}</label>
                            <input type="email" name="wp_admin_email" value="{{ old('wp_admin_email') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="admin@example.com">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('WP Admin Username') }}</label>
                            <input type="text" name="wp_admin_user" value="{{ old('wp_admin_user', 'admin') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-400 mb-1">{{ __('WP Admin Password') }}</label>
                            <input type="password" autocomplete="new-password" name="wp_admin_password" value="{{ old('wp_admin_password') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="{{ __('Leave blank = same as site password') }}">
                        </div>
                    </div>
                </div>

                <!-- Assignment -->
                <h3 class="text-lg font-bold text-white border-b border-gray-800 pb-2 pt-2">{{ __('👤 Assignment') }}</h3>

                <!-- ROW 1: Client + Plan (2 per line) -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="flex items-center justify-between text-sm text-gray-400 mb-1">
                            <span>{{ __('Assign to Client *') }}</span>
                            <a href="{{ route('admin.clients.create') }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-400 hover:text-blue-300 transition">
                                <i class="fa-solid fa-user-plus text-[10px]"></i>
                                <span>{{ __('Add New Client') }}</span>
                            </a>
                        </label>
                        <select name="user_id" id="user_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
                            <option value="">{{ __('— Select Client —') }}</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" data-cp-username="{{ $u->cp_username }}" data-cp-password="{{ $u->cp_password }}" {{ (string)request('user_id') === (string)$u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Plan *') }}</label>
                        <select name="plan_id" id="plan_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->price_monthly }}" data-is-free="{{ $p->is_free ? '1' : '0' }}" data-allowed-site-types="{{ json_encode($p->allowed_site_types) }}">{{ $p->name }} ({{ \App\Models\Setting::money($p->price_monthly) }}{{ __('/mo)') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- ROW 2: Server + Next Due Date (2 per line) -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Server *') }}</label>
                        <select name="server_id" id="server_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
                            <option value="">{{ __('— Select Server —') }}</option>
                            @foreach($servers as $s)
                                <option value="{{ $s->id }}" data-base-domain="{{ $s->base_domain }}" data-panel="{{ $s->locked() ? '' : $s->panelUrl() }}" {{ (old('server_id', $server_id ?? $servers->firstWhere('is_default', true)?->id ?? '') == $s->id) ? 'selected' : '' }} @disabled($s->locked())>{{ $s->name }} ({{ $s->locked() ? __('Needs Pro') : $s->hostname_or_ip }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">{{ __('Next Due Date *') }}</label>
                        <input type="text" name="next_due_date" id="next_due_date" value="{{ old('next_due_date', now()->addMonth()->format($dateFormat)) }}"
                               class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-800">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg transition font-semibold w-full lg:w-auto">
                        {{ __('🚀 Provision Host on CloudPanel') }}
                    </button>
                    <p class="text-xs text-gray-500 mt-2">{{ __('This will create the site, database, SSL certificate and optionally install WordPress on the selected server.') }}</p>
                </div>
            </form>
        </div>

        <!-- Right Column: Live Credentials Preview (5/12 width) -->
        <div class="lg:col-span-5">
            <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl sticky top-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-white uppercase tracking-widest flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice text-blue-400"></i> {{ __('Credentials Preview') }}
                    </h3>
                    <!-- Copy to Clipboard Button -->
                    <button x-show="hasStarted" type="button" @click="copyCredentials()" class="text-xs text-blue-400 hover:text-blue-300 transition flex items-center gap-1.5 focus:outline-none" x-cloak>
                        <i class="fa-solid" :class="copied ? 'fa-check text-green-400' : 'fa-copy'"></i> 
                        <span x-text="copied ? @js(__('Copied!')) : @js(__('Copy'))"></span>
                    </button>
                </div>
                
                <!-- Empty state when domain is not filled out -->
                <div x-show="!hasStarted" class="flex flex-col items-center justify-center text-center py-36 text-gray-500 border border-dashed border-gray-800 rounded-xl bg-gray-950/20">
                    <i class="fa-solid fa-file-signature text-4xl mb-4 text-gray-700 animate-pulse"></i>
                    <p class="text-xs px-6 leading-relaxed">{{ __('Enter a domain name to generate the accounts and credentials document preview.') }}</p>
                </div>

                <pre x-show="hasStarted" 
                     id="credentialsText" 
                     class="text-xs font-mono text-gray-300 bg-gray-950 p-4 rounded-xl border border-gray-800 overflow-x-auto whitespace-pre-wrap select-all leading-relaxed" 
                     style="min-height: 520px; max-height: calc(100vh - 200px); overflow-y: auto;"
                     x-text="credentialsText"
                     x-cloak></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('subscriptionForm', () => ({
        siteType: @js(old('site_type', 'wordpress')),
        nodeVersion: @js(old('nodejs_version', \App\Support\SiteOptions::get('nodejs_versions')[0])),
        pythonVersion: @js(old('python_version', \App\Support\SiteOptions::get('python_versions')[0])),
        template: @js(old('vhost_template', 'Generic')),
        mode: @js($defaultMode),
        subPrefix: @js($defaultPrefix),
        baseDomain: @js($defaultBase),
        customDomain: @js($defaultCustom),
        siteUser: @js($oldSiteUser),
        sitePass: @js($oldSitePass),
        userEdited: @js($oldSiteUser !== ''),
        passEdited: @js($oldSitePass !== ''),
        phpVersion: @js(old('php_version', '8.4')),
        clientsList: @js($users),
        clientName: '',
        cpUsername: '',
        cpPassword: '',
        serverName: '',
        serverIp: '',
        serverPanel: '',
        createDb: false,
        dbName: '',
        dbUser: '',
        dbPass: '',
        planSupportsDb: true,
        copied: false,

        get domain() {
            return this.mode === 'subdomain'
                ? (this.subPrefix.trim().toLowerCase() + '.' + this.baseDomain)
                : this.customDomain.trim().toLowerCase();
        },

        get domainPrefix() {
            const src = this.mode === 'subdomain' ? this.subPrefix : this.customDomain.split('.')[0];
            return (src || '').toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 32);
        },

        suggestPassword(user) {
            const u = (user || '').toLowerCase().replace(/[^a-z0-9]/g, '');
            if (!u) return 'StrongP@ss123!';
            const mid = Math.floor(u.length / 2);
            return u.slice(0, mid) + '123' + u.slice(mid) + '!';
        },

        init() {
            this.$watch('mode', () => { if (!this.userEdited) this.siteUser = this.domainPrefix; });
            this.$watch('subPrefix', () => { 
                if (!this.userEdited) this.siteUser = this.domainPrefix; 
                this.updateDbDefaults();
            });
            this.$watch('customDomain', () => { 
                if (!this.userEdited) this.siteUser = this.domainPrefix; 
                this.updateDbDefaults();
            });
            this.$watch('siteUser', (val) => { 
                if (!this.passEdited) this.sitePass = this.suggestPassword(val); 
            });
            
            // WordPress always needs a database
            if (this.siteType === 'wordpress') this.createDb = true;
            this.$watch('siteType', (val) => { this.createDb = val === 'wordpress'; });

            // Auto enable database if template defaults to WordPress/WooCommerce
            this.$watch('template', (val) => {
                if (val === 'WordPress' || val === 'WooCommerce') {
                    this.createDb = true;
                }
            });
        },

        updateDbDefaults() {
            const prefix = this.domainPrefix;
            if (prefix) {
                const safePrefix = prefix.toLowerCase().replace(/[^a-z0-9-]/g, '-');
                this.dbName = safePrefix.slice(0, 12) + '-db';
                this.dbUser = safePrefix.slice(0, 10) + '-dbusr';
                if (!this.dbPass) {
                    this.dbPass = this.suggestPassword(this.dbName);
                }
            }
        },

        get hasStarted() {
            return this.mode === 'subdomain' 
                ? this.subPrefix.trim() !== '' 
                : this.customDomain.trim() !== '';
        },

        copyCredentials() {
            const text = this.credentialsText;
            navigator.clipboard.writeText(text).then(() => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            });
        },

        // the same sheet the page of the hosting shows, in the language of the panel
        sheet: @js(\App\Support\AccessSheet::template()),

        get credentialsText() {
            const client = @js('['.__('Select a client').']'), server = @js('['.__('Select a server').']'), automatic = @js('['.__('Automatic').']');
            const database = this.planSupportsDb && this.createDb;
            const language = ({ nodejs: 'Node.js', python: 'Python' })[this.siteType] || 'PHP';
            const version = ({ nodejs: this.nodeVersion, python: this.pythonVersion, static: '', 'reverse-proxy': '', redirect: '' })[this.siteType] ?? this.phpVersion;
            const application = ({
                wordpress: 'WordPress', static: @js(__('Static HTML')), 'reverse-proxy': @js(__('Reverse Proxy')), redirect: @js(__('Redirect')),
                nodejs: 'Node.js ' + this.nodeVersion, python: 'Python ' + this.pythonVersion,
            })[this.siteType] || (this.template === 'Generic' || !this.template ? 'PHP' : this.template);
            const domain = this.domain || @js('['.__('Type the domain').']');
            const values = {
                domain: domain, root: domain, language: language, version: version ? language + ' ' + version : '',
                application: application, platform: application.replace(/\s+\d[\d.]*$/, ''),
                server: this.serverName || server,
                ip: this.serverIp || server,
                panel: this.serverPanel || server,
                panel_host: this.serverPanel.replace(/^https?:\/\//, '') || server,
                cp_user: this.clientName ? this.cpUsername : client,
                cp_password: this.clientName ? this.cpPassword : client,
                user: this.siteUser || automatic,
                password: this.sitePass || automatic,
                db: database ? this.dbName || automatic : '',
                db_user: database ? this.dbUser || automatic : '',
                db_password: database ? this.dbPass || automatic : '',
            };
            return this.sheet.replace(/\{(\w+)\}/g, (all, token) => values[token] || @js(\App\Support\AccessSheet::UNKNOWN));
        }
    }));
});

document.addEventListener('DOMContentLoaded', function() {
    const phpFormat = @json($dateFormat);
    const fpFormatMap = {
        'Y-m-d': 'Y-m-d',
        'd/m/Y': 'd/m/Y',
        'm/d/Y': 'm/d/Y',
        'd-m-Y': 'd-m-Y',
        'd.m.Y': 'd.m.Y',
    };
    const fpFormat = fpFormatMap[phpFormat] || 'Y-m-d';

    flatpickr("#next_due_date", {
        theme: "dark",
        dateFormat: fpFormat,
        disableMobile: "true"
    });

    const planEl = document.getElementById('plan_id');
    const userEl = document.getElementById('user_id');
    const serverEl = document.getElementById('server_id');

    // Searchable dropdowns
    let userSelect = null;
    if (userEl) {
        userSelect = new Choices(userEl, {
            allowHTML: false,
            searchEnabled: true,
            searchPlaceholderValue: @json(__('Type to search by name, email or CP user…')),
            searchResultLimit: 20,
            itemSelectText: '',
            shouldSort: false
        });
        window.__clientChoices = userSelect;
        if (userEl.value) {
            userEl.dispatchEvent(new Event('change'));
        }
    }

    if (planEl) {
        new Choices(planEl, {
            allowHTML: false,
            searchEnabled: true,
            searchPlaceholderValue: @json(__('Type to search plans…')),
            itemSelectText: '',
            shouldSort: false
        });
    }

    // the plan says where its hostings go; it can still be changed by hand
    const planServers = @js($plans->pluck('server_id', 'id'));
    const useServerOfPlan = function () {
        const wanted = String(planServers[planEl.value] || '');
        if (wanted && wanted !== serverEl.value && [...serverEl.options].some(o => o.value === wanted)) {
            serverEl.value = wanted;
            serverEl.dispatchEvent(new Event('change'));
        }
    };
    if (planEl && serverEl) {
        planEl.addEventListener('change', useServerOfPlan);
        // an address or a rejected form that already names a server wins
        if (! @js((bool) (old('server_id') ?: request('server_id')))) {
            setTimeout(useServerOfPlan, 0);
        }
    }

    // picking a domain picks the server that domain points to
    document.getElementById('base_domain_pick')?.addEventListener('change', function () {
        const option = [...serverEl.options].find(o => o.dataset.baseDomain === this.value);
        if (option && option.value !== serverEl.value) {
            serverEl.value = option.value;
            serverEl.dispatchEvent(new Event('change'));
        }
    });

    // Set choices options for client select depending on the server select
    if (serverEl) {
        serverEl.addEventListener('change', function() {
            const serverId = this.value;
            if (!serverId) {
                userSelect.clearStore();
                userSelect.setChoices([{value: '', label: 'Select a server first', disabled: true, selected: true}], 'value', 'label', true);
                return;
            }

            const prevValue = userEl.value || (new URLSearchParams(window.location.search).get('user_id') || '');
            userSelect.clearStore();
            userSelect.setChoices([{value: '', label: 'Loading...', disabled: true, selected: true}], 'value', 'label', true);
            fetch('/admin/api/servers/' + serverId + '/clients')
                .then(r => r.json())
                .then(clients => {
                    userSelect.clearStore();
                    const component = Alpine.$data(document.getElementById('user_id').closest('[x-data]'));
                    if (component) {
                        component.clientsList = clients;
                    }
                    if (clients.length === 0) {
                        userSelect.setChoices([{value: '', label: 'No clients found on this server', disabled: true, selected: true}], 'value', 'label', true);
                    } else {
                        const choices = clients.map(c => ({
                            value: c.id, 
                            label: c.name + ' (' + c.email + ')',
                            selected: c.id == prevValue,
                            customProperties: {
                                cpUsername: c.cp_username,
                                cpPassword: c.cp_password
                            }
                        }));
                        const hasSelected = choices.some(ch => ch.selected);
                        const placeholder = { value: '', label: '— Select Client —', selected: !hasSelected };
                        userSelect.setChoices([placeholder].concat(choices), 'value', 'label', true);
                    }
                    
                    // Trigger manual change to let Alpine update cp details
                    userEl.dispatchEvent(new Event('change'));
                })
                .catch(err => {
                    console.error(err);
                    userSelect.clearStore();
                    userSelect.setChoices([{value: '', label: 'Error loading clients', disabled: true, selected: true}], 'value', 'label', true);
                });

            // Update base domain for subdomains
            fetch('/admin/api/servers/' + serverId)
                .then(r => r.json())
                .then(data => {
                    if (data.base_domain && document.querySelector('[x-data]')) {
                        const component = Alpine.$data(document.getElementById('next_due_date').closest('[x-data]'));
                        if (component) {
                            component.baseDomain = data.base_domain;
                        }
                    }
                });
        });
    }

    // Live update listeners for selections
    if (planEl) {
        planEl.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const component = Alpine.$data(document.getElementById('plan_id').closest('[x-data]'));
            if (component && opt) {
                const siteTypesRaw = opt.getAttribute('data-allowed-site-types') || '[]';
                try {
                    const siteTypes = JSON.parse(siteTypesRaw);
                    if (Array.isArray(siteTypes)) {
                        if (siteTypes.includes('static') && !siteTypes.includes('php') && !siteTypes.includes('wp')) {
                            component.planSupportsDb = false;
                            component.createDb = false;
                        } else {
                            component.planSupportsDb = true;
                        }
                    }
                } catch(e) {
                    component.planSupportsDb = true;
                }
            }
        });
    }

    if (userEl) {
        userEl.addEventListener('change', function() {
            const val = this.value;
            const component = Alpine.$data(document.getElementById('user_id').closest('[x-data]'));
            if (component) {
                if (val) {
                    const client = component.clientsList ? component.clientsList.find(c => c.id == val) : null;
                    if (client) {
                        component.clientName = client.name;
                        component.cpUsername = client.cp_username || '';
                        component.cpPassword = client.cp_password || '';
                    } else {
                        const opt = this.options[this.selectedIndex];
                        if (opt && opt.value) {
                            component.clientName = opt.text.split('(')[0].trim();
                            component.cpUsername = opt.getAttribute('data-cp-username') || '';
                            component.cpPassword = opt.getAttribute('data-cp-password') || '';
                        } else {
                            component.clientName = '';
                            component.cpUsername = '';
                            component.cpPassword = '';
                        }
                    }
                } else {
                    component.clientName = '';
                    component.cpUsername = '';
                    component.cpPassword = '';
                }
            }
        });
    }

    if (serverEl) {
        serverEl.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const component = Alpine.$data(document.getElementById('server_id').closest('[x-data]'));
            if (component) {
                if (opt && opt.value) {
                    component.serverName = opt.text.split('(')[0].trim();
                    component.serverIp = opt.text.slice(opt.text.indexOf('(') + 1, -1);
                    component.serverPanel = opt.getAttribute('data-panel') || '';
                } else {
                    component.serverName = '';
                    component.serverIp = '';
                    component.serverPanel = '';
                }
            }
        });
    }

    // Trigger initial load
    setTimeout(() => {
        if (serverEl && serverEl.value) {
            serverEl.dispatchEvent(new Event('change'));
        }
        if (planEl && planEl.value) {
            planEl.dispatchEvent(new Event('change'));
        }
        if (userEl && userEl.value) {
            userEl.dispatchEvent(new Event('change'));
        }
    }, 100);
});
</script>
@endpush
