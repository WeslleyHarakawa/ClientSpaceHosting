@extends('layouts.admin')
@section('header', __('Add Server'))
@section('content')
@php($savedToken = \App\Models\Setting::get('cloudflare_token', '') !== '')
<div x-data="{ setupCloudflare: true, sending: false }" class="max-w-3xl">

    @if($errors->any())
    <div role="alert" class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">
        <p class="font-semibold mb-1">{{ __('The server was not added.') }}</p>
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif
    
    <form action="{{ route('admin.servers.store') }}" method="POST" class="space-y-6" @submit="sending = true">
        @csrf

        <!-- Common Fields -->
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-400 mb-1">{{ __('Server Name *') }}</label>
                <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="{{ __('Production EU') }}" required>
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-1">{{ __('IP / Hostname') }}</label>
                <p class="px-4 py-2.5 text-sm text-gray-300">{{ config('clientspace.server_ip') ?: '127.0.0.1' }} · {{ __('This is the server of the panel itself.') }}</p>
            </div>
        </div>

        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Base Domain (for subdomains)') }}</label>
            <input type="text" name="base_domain" list="cf-zones" value="{{ old('base_domain') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" placeholder="{{ __('e.g. example.com') }}" required>
            <div class="mt-2 flex items-start gap-2">
                <input type="checkbox" name="setup_cloudflare" id="setup_cloudflare" value="1" x-model="setupCloudflare" class="mt-1 bg-gray-900 border-gray-700 text-blue-600 rounded">
                <label for="setup_cloudflare" class="text-xs text-gray-400">
                    {{ __('Automatically create Wildcard DNS (') }}<span class="text-gray-300 font-mono">*</span>{{ __(') on Cloudflare for this domain.') }}
                </label>
            </div>
            
            <!-- Cloudflare API Token Field -->
            <div x-show="setupCloudflare" x-transition class="mt-3 bg-gray-800/80 p-4 rounded-lg border border-gray-700">
                <label class="block text-sm text-gray-300 mb-1">{{ __('Cloudflare API Token *') }}</label>
                <input type="text" name="cloudflare_token" value="{{ old('cloudflare_token') }}" :required="setupCloudflare && ! @js($savedToken)" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono" placeholder="{{ $savedToken ? __('Empty: the token saved in Settings is used') : __('Your Cloudflare API Token') }}">
                <div class="mt-2 text-xs text-gray-400 flex items-start gap-2">
                    <i class="fa-solid fa-circle-info text-blue-400 mt-0.5"></i>
                    <div>
                        {{ __('One token per server. Needs') }} <strong>{{ __('Zone.DNS (Edit)') }}</strong> {{ __('and') }} <strong>{{ __('Zone.Zone (Read)') }}</strong> {{ __('permissions.') }} 
                        <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" class="text-blue-400 hover:text-blue-300 underline">{{ __('Get your token here') }} <i class="fa-solid fa-external-link-alt text-[10px]"></i></a>
                    </div>
                <datalist id="cf-zones"></datalist>
                <button type="button" id="cf-find" class="mt-3 bg-gray-700 hover:bg-gray-600 text-white text-xs font-semibold px-4 py-2 rounded-lg">{{ __('Find my domains') }}</button>
                <span id="cf-result" class="ml-2 text-xs" role="status"></span>
                </div>
            </div>
        </div>

        <button type="submit" :disabled="sending" class="disabled:opacity-60 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg transition text-sm font-medium flex items-center gap-2">
            <i class="fa-solid fa-check"></i>
            <span x-text="sending ? @js(__('Connecting…')) : @js(__('Save & Connect'))"></span>
        </button>
    </form>
</div>
<script>
document.getElementById('cf-find').addEventListener('click', async function () {
    const token = document.querySelector('[name=cloudflare_token]').value.trim();
    const result = document.getElementById('cf-result');
    const domain = document.querySelector('[name=base_domain]');
    if (!token && !@js($savedToken)) return;
    this.disabled = true;
    result.textContent = '…';
    const response = await fetch(@js(route('admin.servers.zones')), { method: 'POST', body: JSON.stringify({ token }),
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('input[name=_token]').value } });
    const data = await response.json().catch(() => ({}));
    this.disabled = false;
    result.className = 'ml-2 text-xs ' + (response.ok ? 'text-emerald-400' : 'text-rose-400');
    if (!response.ok) { result.textContent = data.message || 'Error'; return; }
    const list = document.getElementById('cf-zones');
    list.textContent = '';
    data.zones.forEach(z => list.append(new Option(z, z)));
    if (data.zones.length === 1 && !domain.value) domain.value = data.zones[0];
    result.textContent = @js(__('Token accepted. Domains:')) + ' ' + data.zones.join(', ');
});
</script>
@endsection
