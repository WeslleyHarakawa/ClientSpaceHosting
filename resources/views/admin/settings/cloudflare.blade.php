@extends('layouts.admin')
@section('header', __('Cloudflare Integration'))
@section('content')

@if(session('success'))
    <div class="mb-6 flex items-center gap-3 px-5 py-4 bg-green-900/30 border border-green-700/50 text-green-300 rounded-xl text-sm">
        <i class="fa-solid fa-circle-check text-green-400"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div class="mb-6 px-5 py-4 bg-red-900/30 border border-red-700/50 text-red-300 rounded-xl text-sm space-y-1">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
@endif

<div class="grid grid-cols-3 gap-8 items-start">

    {{-- ─── LEFT: Token form (2/3) ───────────────────────────────────────────── --}}
    <div class="col-span-2 space-y-6">

        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf

            {{-- API Token card --}}
            <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-5">
                <h3 class="text-base font-bold text-white flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-orange-600/20 text-orange-400 flex items-center justify-center text-lg">
                        <i class="fa-brands fa-cloudflare"></i>
                    </span>
                    {{ __('Cloudflare API Token') }}
                </h3>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('API Token') }}</label>
                    <div class="relative">
                        <input type="password" name="cloudflare_token" id="cf_token"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 pr-12 text-sm font-mono focus:ring-2 focus:ring-orange-500 focus:border-transparent transition placeholder-gray-600"
                            placeholder="{{ $cloudflare_token ? '••••••••••••••••' : __('Paste your Cloudflare API Token here') }}"
                            autocomplete="new-password">
                        <button type="button" id="cf_toggle"
                            onclick="(function(){ var i=document.getElementById('cf_token'); var ic=document.getElementById('cf_eye'); if(i.type==='password'){i.type='text';ic.classList.replace('fa-eye','fa-eye-slash');}else{i.type='password';ic.classList.replace('fa-eye-slash','fa-eye');} })()"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-300 transition p-1">
                            <i id="cf_eye" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                    <p class="text-xs text-gray-600">{{ __('This token is stored encrypted and never exposed in plain text after saving.') }}</p>
                </div>

                {{-- Status indicator --}}
                <div class="flex items-center gap-2 mt-1">
                    @if($cloudflare_token)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-green-900/30 border border-green-700/40 text-green-400 text-xs font-semibold rounded-full">
                            <i class="fa-solid fa-circle text-[7px]"></i> {{ __('Token configured') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-900/30 border border-amber-700/40 text-amber-400 text-xs font-semibold rounded-full">
                            <i class="fa-solid fa-circle text-[7px]"></i> {{ __('Not configured — DNS automation disabled') }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Required permissions --}}
            <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 mt-6">
                <h3 class="text-base font-bold text-white flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-xl bg-gray-700/40 text-gray-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    {{ __('Required Token Permissions') }}
                </h3>
                <p class="text-xs text-gray-500 mb-4">{{ __('When creating the token in Cloudflare, set') }} <strong class="text-gray-300">{{ __('exactly these permissions') }}</strong>:</p>
                <div class="space-y-2">
                    @foreach([
                        ['Zone','DNS','Edit','Allows creating/updating A, CNAME and TXT records for new subdomains'],
                        ['Zone','Zone','Read','Allows reading zone ID to target the right domain'],
                        ['Zone','SSL and Certificates','Edit','Required for automatic SSL issuance via Let\'s Encrypt'],
                    ] as [$res,$perm,$lvl,$why])
                    <div class="flex items-start gap-3 bg-gray-950/50 border border-gray-800/60 rounded-xl px-4 py-3">
                        <div class="flex gap-2 flex-shrink-0 mt-0.5">
                            <span class="px-2 py-0.5 bg-orange-900/30 text-orange-300 text-[10px] font-mono rounded">{{ $res }}</span>
                            <span class="px-2 py-0.5 bg-blue-900/30 text-blue-300 text-[10px] font-mono rounded">{{ $perm }}</span>
                            <span class="px-2 py-0.5 bg-green-900/30 text-green-300 text-[10px] font-mono rounded">{{ $lvl }}</span>
                        </div>
                        <p class="text-xs text-gray-500">{{ __($why) }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end mt-5">
                <button type="submit"
                    class="bg-orange-600 hover:bg-orange-700 text-white px-10 py-3 rounded-xl text-sm font-bold uppercase tracking-widest shadow-lg transition">
                    {{ __('Save Token') }}
                </button>
            </div>
        </form>

    </div>

    {{-- ─── RIGHT: Info panel (1/3) ─────────────────────────────────────────── --}}
    <div class="col-span-1 sticky top-6 space-y-4">

        {{-- Why Cloudflare --}}
        <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-6 py-5">
            <h4 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
                <i class="fa-brands fa-cloudflare text-orange-400"></i>
                {{ __('Why Cloudflare?') }}
            </h4>
            <ul class="space-y-3">
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-orange-900/40 text-orange-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-globe"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Automatic DNS') }}</strong> {{ __('— when a new hosting subscription is provisioned, the subdomain DNS record is created in Cloudflare automatically') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-blue-900/40 text-blue-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('SSL Certificates') }}</strong> {{ __('— CloudPanel triggers Let\'s Encrypt via DNS challenge; Cloudflare validates ownership automatically') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 pb-1">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-purple-900/40 text-purple-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-bolt"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Zero manual steps') }}</strong> {{ __('— no need to log into Cloudflare per client; fully automated from the portal') }}</span>
                </li>
            </ul>
        </div>

        {{-- How to get token --}}
        <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-6 py-5">
            <h4 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
                <i class="fa-solid fa-key text-yellow-400"></i>
                {{ __('How to get the API Token') }}
            </h4>
            <ol class="space-y-3">
                @php $b = fn (string $t) => '<strong class="text-gray-300">'.$t.'</strong>'; @endphp
                @foreach([
                    [e(__('Log in to')),'dash.cloudflare.com'],
                    [e(__('Click your profile avatar (top-right)')).' → '.$b('My Profile'),null],
                    [e(__('Go to')).' '.$b('API Tokens').' → '.$b('Create Token'),null],
                    [e(__('Choose')).' '.$b('Create Custom Token'),null],
                    [e(__('Add the three permissions shown on the left')),null],
                    [e(__('Under Zone Resources select All zones (or a specific zone)')),null],
                    [e(__('Click')).' '.$b('Continue to summary').' → '.$b('Create Token'),null],
                    [e(__('Copy the token immediately — it is shown only once')),null],
                ] as $i => [$step, $link])
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-orange-600/30 text-orange-300 text-[10px] font-bold flex items-center justify-center mt-0.5">{{ $i+1 }}</span>
                    <span class="text-xs text-gray-400 leading-relaxed">
                        {!! $step !!}
                        @if($link)<span class="font-mono text-orange-400">{{ $link }}</span>@endif
                    </span>
                </li>
                @endforeach
            </ol>
        </div>

        {{-- Important note --}}
        <div class="bg-amber-950/30 border border-amber-800/40 rounded-2xl px-6 py-4">
            <div class="flex items-start gap-2 text-amber-300 text-xs">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 flex-shrink-0"></i>
                <p>{{ __('Your domain\'s nameservers must point to') }} <strong>Cloudflare</strong>{{ __('. If you\'re using another DNS provider, automated provisioning will not work.') }}</p>
            </div>
        </div>

    </div>
</div>
@endsection
