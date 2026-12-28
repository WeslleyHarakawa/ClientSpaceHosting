@extends('layouts.admin')
@section('header', $subscription->domain)
@section('content')

@php
    $server = $subscription->server;
    $client = $subscription->user;
    $plan = $subscription->plan;
    [$panelUser, $panelPassword] = $subscription->panelLogin();
    $panel = $server?->panelUrl();
    $due = $subscription->next_due_date;
    $late = $due && $due->lt(today()) && ! $plan?->is_free;
    $date = fn ($d) => $d?->format(\App\Models\Setting::dateFormat()) ?? '';
    $isWp = $subscription->site_type === 'wordpress' || in_array($subscription->vhost_template, ['WordPress', 'WooCommerce'], true);
    $limit = $plan?->diskLimit();
    $unpaid = $invoices->where('status', 'unpaid');
    $colour = ['Active' => 'bg-green-900 text-green-300', 'Suspended' => 'bg-red-900 text-red-300'][$subscription->status] ?? 'bg-yellow-900 text-yellow-300';
    $card = 'bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl';
    $head = 'text-base font-bold text-white mb-5 flex items-center gap-2';
    $credentialsText = \App\Support\AccessSheet::fill($subscription->stack() + [
        'domain' => $subscription->domain, 'root' => $subscription->root(), 'server' => $server?->name, 'ip' => $server?->hostname_or_ip, 'panel' => $panel,
        'cp_user' => $panelUser, 'cp_password' => $panelPassword,
        'user' => $subscription->cp_user, 'password' => $subscription->cp_password,
        'db' => $subscription->db_name, 'db_user' => $subscription->db_user, 'db_password' => $subscription->db_password,
    ]);
@endphp

<div class="mb-6 flex flex-wrap justify-between items-center gap-4">
    <a href="{{ route('admin.subscriptions.index') }}" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-2 text-sm font-semibold">
        <i class="fa-solid fa-arrow-left"></i> {{ __('Back to Subscriptions') }}
    </a>
    <div class="flex flex-wrap gap-3">
        <a href="https://{{ $subscription->domain }}" target="_blank" rel="noopener" class="bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap"><i class="fa-solid fa-arrow-up-right-from-square text-xs mr-1"></i> {{ __('Open the site') }}</a>
        <a href="{{ route('admin.subscriptions.edit', $subscription) }}" class="bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap"><i class="fa-solid fa-pen text-xs mr-1"></i> {{ __('Edit') }}</a>
        @if($subscription->status == 'Active')
            <form action="{{ route('admin.subscriptions.suspend', $subscription) }}" method="POST">@csrf
                <button class="bg-orange-600/20 text-orange-400 hover:bg-orange-600 hover:text-white px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">{{ __('Suspend Host') }}</button>
            </form>
        @else
            <form action="{{ route('admin.subscriptions.unsuspend', $subscription) }}" method="POST">@csrf
                <button class="bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white px-4 py-2 rounded-lg text-sm font-semibold transition whitespace-nowrap">{{ __('Activate Host') }}</button>
            </form>
        @endif
    </div>
</div>

@if($errors->any())
<p class="mb-6 rounded-lg bg-red-900/40 text-red-300 px-4 py-3 text-sm">{{ $errors->first() }}</p>
@endif

<!-- At a glance -->
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('Status') }}</p>
        <span class="px-3 py-1 rounded-full text-sm font-semibold {{ $colour }}">{{ __($subscription->status) }}</span>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('Plan') }}</p>
        <p class="text-lg font-bold text-white">{{ $plan?->name ?? '—' }}</p>
        @if($plan)<p class="text-xs text-gray-400">{{ $plan->is_free ? __('Free') : __(':price per month', ['price' => \App\Models\Setting::money($plan->price_monthly)]) }}</p>@endif
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('Next due date') }}</p>
        <p class="text-lg font-bold {{ $late ? 'text-red-400' : 'text-white' }}">{{ $date($due) ?: '—' }}</p>
        @if($due)<p class="text-xs {{ $late ? 'text-red-400' : 'text-gray-400' }}">{{ $due->isToday() ? __('Today') : $due->diffForHumans(today(), ['syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}</p>@endif
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('Disk space') }}</p>
        <p class="text-lg font-bold text-white">{{ $subscription->disk() === null ? '—' : \App\Support\Disk::human($subscription->disk()) }}</p>
        <p class="text-xs text-gray-400">{{ $subscription->disk() === null ? __('Not measured yet') : ($limit ? __(':limit in the plan', ['limit' => \App\Support\Disk::human($limit)]) : __('Unlimited')) }}</p>
    </div>
</div>

<style>
    /* both columns end on the same line: the document takes the space that is left and scrolls inside */
    .cs-cols > div { display: flex; flex-direction: column; gap: 1.5rem; min-width: 0; }
    .cs-cols > div > :last-child { flex: 1 0 auto; }
    .cs-doc pre { max-height: 26rem; overflow-y: auto; }
    @media (min-width: 1280px) {
        .cs-cols > .cs-side > .cs-doc { position: relative; flex: 1 1 26rem; min-height: 26rem; }
        .cs-doc > div { position: absolute; inset: 1.5rem; display: flex; flex-direction: column; }
        .cs-doc pre { flex: 1 1 0; min-height: 0; max-height: none; }
    }
</style>
<div class="cs-cols grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div>
        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-solid fa-globe text-blue-400"></i> {{ __('Hosting') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => __('Domain'), 'value' => $subscription->domain, 'link' => 'https://'.$subscription->domain, 'blank' => true])
                @include('partials.field', ['label' => __('Platform'), 'value' => $subscription->platform(), 'empty' => __('Not known yet')])
                @include('partials.field', ['label' => __('Server'), 'value' => $server?->name, 'link' => $server ? route('admin.servers.show', $server) : null])
                @include('partials.field', ['label' => __('Server IP'), 'value' => $server?->hostname_or_ip, 'copy' => true])
                @if($subscription->redirect_url)
                    @include('partials.field', ['label' => __('Redirect to'), 'value' => $subscription->redirect_url, 'class' => 'sm:col-span-2'])
                @endif
                @include('partials.field', ['label' => __('Site folder'), 'value' => $subscription->cp_user ? "/home/{$subscription->cp_user}/htdocs/{$subscription->root()}" : '', 'copy' => true, 'class' => 'sm:col-span-2'])
                @include('partials.field', ['label' => __('In the panel since'), 'value' => $date($subscription->created_at)])
            </div>
        </div>

        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-solid fa-gauge-high text-blue-400"></i> {{ __('CloudPanel access') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => 'CloudPanel', 'value' => $panel, 'link' => $panel ? $panel.'/login' : null, 'blank' => true, 'class' => 'sm:col-span-2'])
                @include('partials.field', ['label' => __('Username'), 'value' => $panelUser, 'copy' => true, 'empty' => __('No login')])
                @include('partials.field', ['label' => __('Password'), 'value' => $panelPassword, 'secret' => true, 'empty' => $panelUser ? __('Not known') : '—'])
            </div>
            @if(! $panelUser)
            <p class="text-xs text-gray-400 mt-4">{{ __('In CloudPanel no client login is linked to this site: only its administrators see it.') }}</p>
                @include('partials.known-password', ['of' => 'panel', 'login' => true])
            @elseif(! $panelPassword)
                @include('partials.known-password', ['of' => 'panel'])
            @endif
        </div>

        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-solid fa-user text-blue-400"></i> {{ __('Client') }}</h3>
            @if($client)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => __('Name'), 'value' => $client->name, 'link' => route('admin.clients.show', $client)])
                @include('partials.field', ['label' => __('Company'), 'value' => $client->company])
                @include('partials.field', ['label' => __('Email'), 'value' => $client->email, 'link' => 'mailto:'.$client->email])
                @include('partials.field', ['label' => __('Phone'), 'value' => $client->phone])
            </div>
            @else
            <p class="text-sm text-gray-500">—</p>
            @endif
        </div>

        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-solid fa-file-invoice text-blue-400"></i> {{ __('Invoices') }}</h3>
            @forelse($invoices as $invoice)
            <a href="{{ route('admin.invoices.show', $invoice) }}" class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-gray-800 text-sm hover:bg-gray-800/40">
                <span class="font-semibold text-blue-400">{{ $invoice->number }}</span>
                <span class="text-gray-400">{{ $date($invoice->due_at) }}</span>
                <span class="font-semibold text-gray-200">{{ $invoice->money($invoice->total) }}</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $invoice->status === 'paid' ? 'bg-green-900 text-green-300' : ($invoice->isOverdue() ? 'bg-red-900 text-red-300' : 'bg-yellow-900 text-yellow-300') }}">{{ $invoice->isOverdue() ? __('Overdue') : __(ucfirst($invoice->status)) }}</span>
            </a>
            @empty
            <p class="text-sm text-gray-500">{{ __('No invoices yet.') }}</p>
            @endforelse
        </div>

        <div class="{{ $card }} text-sm text-gray-200" id="disk">
            <h3 class="{{ $head }}"><i class="fa-solid fa-hard-drive text-blue-400"></i> {{ __('Disk space') }}</h3>
            @if($subscription->disk() === null)
                <p class="text-gray-500">{{ __('Not measured yet. It is measured every three hours.') }}</p>
            @else
                <div class="grid grid-cols-3 gap-5 mb-5">
                    @include('partials.field', ['label' => __('Files'), 'value' => \App\Support\Disk::human($subscription->disk_files)])
                    @include('partials.field', ['label' => __('Databases'), 'value' => \App\Support\Disk::human($subscription->disk_db)])
                    @include('partials.field', ['label' => __('Total'), 'value' => \App\Support\Disk::human($subscription->disk())])
                </div>
                @if($plan)
                    @include('partials.disk-bar', ['label' => __('All sites of this client on :plan', ['plan' => $plan->name]), 'used' => \App\Support\Disk::used($subscription->user_id, $subscription->plan_id), 'limit' => $limit])
                @endif
                <p class="text-xs text-gray-500 mt-2">{{ __('Measured :when. It is measured every three hours.', ['when' => $subscription->disk_at->diffForHumans()]) }}</p>
            @endif
        </div>
    </div>

    <div class="cs-side">
        <div class="{{ $card }}" x-data="{ change: {{ $errors->has('new_password') && in_array(old('known'), [null, '', 'site'], true) ? 'true' : 'false' }}, known: {{ old('known') === 'site' ? 'true' : 'false' }}, fresh: '', suggest() { const c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; this.fresh = Array.from(crypto.getRandomValues(new Uint32Array(18)), n => c[n % c.length]).join(''); } }">
            <h3 class="{{ $head }}"><i class="fa-solid fa-terminal text-blue-400"></i> {{ __('SFTP and SSH access') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => __('Username'), 'value' => $subscription->cp_user, 'copy' => true])
                @include('partials.field', ['label' => __('Password'), 'value' => $subscription->cp_password, 'secret' => true, 'empty' => __('Not known')])
                @include('partials.field', ['label' => __('Server'), 'value' => $server?->hostname_or_ip, 'copy' => true])
                @include('partials.field', ['label' => __('Port'), 'value' => '22', 'mono' => true])
            </div>
            @if($subscription->cp_user && $subscription->on_server)
            @unless($subscription->cp_password)
            <p class="text-xs text-gray-400 mt-4">{{ __('The server keeps only an encrypted copy of this password, which cannot be read. Write the one you already have, or set a new one.') }}</p>
            @endunless
            <div x-show="!change" class="mt-4 flex flex-wrap gap-2">
                @unless($subscription->cp_password)
                <button type="button" @click="change = true; known = true; fresh = ''; $nextTick(() => $refs.word.focus())" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">{{ __('I know the password') }}</button>
                @endunless
                <button type="button" @click="change = true; known = false; suggest()" class="{{ $subscription->cp_password ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-800 hover:bg-gray-700' }} text-white text-sm font-semibold px-4 py-2 rounded-lg transition">{{ __('Set a new password') }}</button>
            </div>
            <form x-show="change" x-cloak method="POST" action="{{ route('admin.subscriptions.password', $subscription) }}" class="mt-4 flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="new_password" x-ref="word" x-model="fresh" required :minlength="known ? 1 : 8" :maxlength="known ? 200 : 72" autocomplete="off" :aria-label="known ? @js(__('Password')) : @js(__('New password'))" class="bg-gray-950 border border-gray-700 text-white font-mono text-sm rounded-lg px-3 py-2 flex-1" style="min-width:12rem">
                <input type="hidden" name="known" :value="known ? 'site' : ''">
                <button type="button" x-show="!known" @click="suggest()" class="bg-gray-800 hover:bg-gray-700 text-white text-sm px-3 py-2 rounded-lg" title="{{ __('Suggest another') }}" aria-label="{{ __('Suggest another') }}"><i class="fa-solid fa-rotate"></i></button>
                <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">{{ __('Save') }}</button>
                <button type="button" @click="change = false" class="text-gray-400 text-sm px-2 py-2">{{ __('Cancel') }}</button>
                <p class="text-xs text-gray-400 w-full" x-text="known ? @js(__('It is only saved here: nothing changes on the server.')) : @js(__('The old password stops working at once.'))"></p>
            </form>
            @endif
        </div>

        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-solid fa-database text-emerald-400"></i> {{ __('Database') }}</h3>
            @if($subscription->db_name)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => __('Name'), 'value' => $subscription->db_name, 'copy' => true])
                @include('partials.field', ['label' => __('Username'), 'value' => $subscription->db_user, 'copy' => true, 'empty' => __('Not known')])
                @include('partials.field', ['label' => __('Password'), 'value' => $subscription->db_password, 'secret' => true, 'empty' => __('Not known')])
                @include('partials.field', ['label' => 'phpMyAdmin', 'value' => __('Open'), 'link' => $panel.'/pma', 'blank' => true])
            </div>
            @unless($subscription->db_password)
                @include('partials.known-password', ['of' => 'db'])
            @endunless
            @else
            <p class="text-sm text-gray-500">{{ __('No database is known for this site.') }}</p>
            @endif
        </div>

        @if($isWp)
        <div class="{{ $card }}">
            <h3 class="{{ $head }}"><i class="fa-brands fa-wordpress text-blue-400"></i> WordPress</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.field', ['label' => __('Username'), 'value' => $subscription->wp_user, 'copy' => true, 'empty' => __('Not known')])
                @include('partials.field', ['label' => __('Password'), 'value' => $subscription->wp_password, 'secret' => true, 'empty' => __('Not known')])
                @include('partials.field', ['label' => __('Administration'), 'value' => $subscription->domain.'/wp-admin', 'link' => 'https://'.$subscription->domain.'/wp-admin', 'blank' => true, 'class' => 'sm:col-span-2'])
            </div>
        </div>
        @endif

        <div class="{{ $card }} cs-doc" x-data="{ copied: false, copyDoc() { navigator.clipboard.writeText(document.getElementById('credentialsDoc').innerText).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000) }) } }">
            <div>
            <div class="flex justify-between items-center gap-3 mb-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2"><i class="fa-solid fa-file-lines text-blue-400"></i> {{ __('Credentials Document') }}</h3>
                <button type="button" @click="copyDoc()" class="text-sm text-blue-400 hover:text-blue-300 transition flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid" :class="copied ? 'fa-check text-green-400' : 'fa-copy'"></i>
                    <span x-text="copied ? @js(__('Copied!')) : @js(__('Copy'))">{{ __('Copy') }}</span>
                </button>
            </div>
            <p class="text-xs text-gray-400 mb-3">{{ __('Ready to send to the client. A dash marks what is not known.') }}</p>
            <pre id="credentialsDoc" class="text-xs font-mono text-gray-300 bg-gray-950 p-4 rounded-xl border border-gray-800 whitespace-pre-wrap leading-relaxed" tabindex="0" style="overflow-wrap:anywhere">{{ $credentialsText }}</pre>
            </div>
        </div>
    </div>
</div>
@endsection
