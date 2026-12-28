@extends('layouts.admin')
@section('header', __('Edit Server'))
@section('content')
<div class="max-w-lg mb-6 flex flex-wrap items-center gap-3">
    @if($server->is_default)
        <span class="px-4 py-2 rounded-lg bg-yellow-950/50 text-yellow-400 border border-yellow-900 text-sm font-semibold"><i class="fa-solid fa-star mr-1"></i> {{ __('Primary server') }}</span>
    @else
        <form action="{{ route('admin.servers.makeDefault', $server) }}" method="POST">@csrf
            <button class="px-4 py-2 rounded-lg border border-yellow-800/60 text-yellow-400 hover:bg-yellow-600/20 text-sm font-semibold transition"><i class="fa-regular fa-star mr-1"></i> {{ __('Make primary') }}</button>
        </form>
    @endif
    <form action="{{ route('admin.servers.test', $server) }}" method="POST" onsubmit="this.querySelector('button').disabled = true">@csrf
        <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold transition"><i class="fa-solid fa-plug-circle-check mr-1"></i> {{ __('Test connection') }}</button>
    </form>
</div>

@if($checks = session('checks'))
<div class="max-w-lg mb-6 rounded-xl border border-gray-700 bg-gray-800/50 divide-y divide-gray-700/60">
    <p class="px-4 py-3 text-sm font-bold {{ collect($checks)->every(fn ($c) => $c[0] === 'ok') ? 'text-emerald-400' : 'text-amber-400' }}">
        {{ collect($checks)->every(fn ($c) => $c[0] === 'ok') ? __('Everything is OK.') : __('There is something to fix.') }}
    </p>
    @foreach($checks as [$state, $label, $detail])
    <div class="px-4 py-3 flex gap-3 text-sm">
        <i class="fa-solid mt-0.5 {{ ['ok' => 'fa-circle-check text-emerald-400', 'warn' => 'fa-triangle-exclamation text-amber-400', 'fail' => 'fa-circle-xmark text-rose-400'][$state] }}"></i>
        <div><span class="font-semibold text-white">{{ $label }}</span><p class="text-gray-400">{{ $detail }}</p></div>
    </div>
    @endforeach
    @if($server->dnsToken() !== '' && collect($checks)->contains(fn ($c) => $c[0] === 'warn' && $c[1] === 'Cloudflare'))
    <form action="{{ route('admin.servers.wildcard', $server) }}" method="POST" class="px-4 py-3">@csrf
        <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">{{ __('Create *.:domain now', ['domain' => $server->base_domain]) }}</button>
    </form>
    @endif
</div>
@endif

<form action="{{ route('admin.servers.update', $server) }}" method="POST" class="max-w-lg space-y-4">@csrf @method('PUT')
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Server Name') }}</label><input type="text" name="name" value="{{ $server->name }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('IP / Hostname') }}</label><input type="text" name="hostname_or_ip" value="{{ $server->hostname_or_ip }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Base Domain (for subdomains)') }}</label><input type="text" name="base_domain" value="{{ $server->base_domain }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="{{ __('Optional') }}"></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Cloudflare API Token') }}</label><input type="text" name="cloudflare_token" value="{{ $server->cloudflare_token }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono" placeholder="{{ \App\Models\Setting::get('cloudflare_token', '') !== '' ? __('Empty: the token saved in Settings is used') : __('Optional - Used for auto-creating DNS') }}"></div>
    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg transition text-sm font-medium">{{ __('Update Server') }}</button>
</form>
@endsection
