@extends('layouts.admin')
@section('header', __('SMTP Settings'))
@section('content')

@if(session('success'))
    <div class="mb-6 flex items-center gap-3 px-5 py-4 bg-green-900/30 border border-green-700/50 text-green-300 rounded-xl text-sm">
        <i class="fa-solid fa-circle-check text-green-400"></i> {{ session('success') }}
    </div>
@endif
@if(session('smtp_test_success'))
    <div class="mb-6 flex items-center gap-3 px-5 py-4 bg-green-900/30 border border-green-700/50 text-green-300 rounded-xl text-sm">
        <i class="fa-solid fa-paper-plane text-green-400"></i> {{ session('smtp_test_success') }}
    </div>
@endif
@if(session('smtp_test_error'))
    <div class="mb-6 flex items-start gap-3 px-5 py-4 bg-red-900/30 border border-red-700/50 text-red-300 rounded-xl text-sm">
        <i class="fa-solid fa-triangle-exclamation text-red-400 mt-0.5"></i>
        <div><strong>{{ __('SMTP Test Failed:') }}</strong> {{ session('smtp_test_error') }}</div>
    </div>
@endif
@if($errors->any())
    <div class="mb-6 px-5 py-4 bg-red-900/30 border border-red-700/50 text-red-300 rounded-xl text-sm space-y-1">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
@endif

<div class="grid grid-cols-3 gap-8 items-start">

    {{-- ─── LEFT: Settings form (2/3) ───────────────────────────────────────── --}}
    <div class="col-span-2 space-y-6">

        {{-- Server Configuration --}}
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            <input type="hidden" name="_tab" value="smtp">

            <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-5">
                <h3 class="text-base font-bold text-white flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-purple-600/20 text-purple-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-server"></i>
                    </span>
                    {{ __('Mail Server') }}
                </h3>

                <div class="grid grid-cols-2 gap-5">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('SMTP Host') }}</label>
                        <input type="text" name="smtp_host" value="{{ $smtp_host }}"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-600 focus:border-transparent transition placeholder-gray-600"
                            placeholder="smtp-relay.brevo.com">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('SMTP Port') }}</label>
                        <div class="flex gap-2">
                            <input type="text" name="smtp_port" id="smtp_port" value="{{ $smtp_port }}"
                                class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-600 focus:border-transparent transition placeholder-gray-600"
                                placeholder="587">
                        </div>
                        <div class="flex gap-2 mt-1.5">
                            @foreach(['25'=>'25','465'=>'465 (SSL)','587'=>'587 (TLS)','2525'=>'2525'] as $p=>$label)
                            <button type="button" onclick="document.getElementById('smtp_port').value='{{ $p }}'"
                                class="px-2 py-1 text-xs bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded-lg transition">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Username') }}</label>
                        <input type="text" name="smtp_user" value="{{ $smtp_user }}"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-600 focus:border-transparent transition placeholder-gray-600"
                            placeholder="your-login@smtp-brevo.com" autocomplete="off">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Password') }}</label>
                        <input type="password" name="smtp_pass"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-purple-600 focus:border-transparent transition placeholder-gray-600"
                            placeholder="{{ $smtp_pass ? '••••••••' : '' }}" autocomplete="new-password">
                    </div>
                </div>
            </div>

            {{-- Sender Identity --}}
            <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-5 mt-6">
                <h3 class="text-base font-bold text-white flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-id-card"></i>
                    </span>
                    {{ __('Sender Identity') }}
                </h3>
                <div class="grid grid-cols-2 gap-5">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('From Name') }}</label>
                        <input type="text" name="smtp_from_name" value="{{ $smtp_from_name }}"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-600 focus:border-transparent transition placeholder-gray-600"
                            placeholder="ClientSpace">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('From Address') }}</label>
                        <input type="email" name="smtp_from_address" value="{{ $smtp_from_address }}"
                            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-600 focus:border-transparent transition placeholder-gray-600"
                            placeholder="noreply@yourdomain.com">
                        <p class="text-xs text-gray-600">{{ __('Must be verified in your SMTP provider.') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end mt-5">
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-3 rounded-xl text-sm font-bold uppercase tracking-widest shadow-lg transition">
                    {{ __('Save Settings') }}
                </button>
            </div>
        </form>

        {{-- Test Email --}}
        <form action="{{ route('admin.settings.smtp.test') }}" method="POST">
            @csrf
            <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6">
                <h3 class="text-base font-bold text-white flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-xl bg-emerald-600/20 text-emerald-400 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-flask"></i>
                    </span>
                    {{ __('Test Connection') }}
                </h3>
                <p class="text-sm text-gray-400 mb-4">{{ __('Save your settings first, then send a test email to verify the connection.') }}</p>
                <div class="flex flex-wrap gap-3">
                    <input type="email" name="test_email" placeholder="your@email.com" required
                        class="flex-1 bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-600 focus:border-transparent transition placeholder-gray-600">
                    <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-xl text-sm font-bold transition flex items-center gap-2 whitespace-nowrap">
                        <i class="fa-solid fa-paper-plane text-xs"></i> {{ __('Send Test Email') }}
                    </button>
                </div>
            </div>
        </form>

    </div>

    {{-- ─── RIGHT: Info panel (1/3) ─────────────────────────────────────────── --}}
    <div class="col-span-1 sticky top-6 space-y-4">

        {{-- Why SMTP matters --}}
        <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-6 py-5">
            <h4 class="text-sm font-bold text-white mb-1 flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-amber-400"></i>
                {{ __('Without SMTP the system cannot send:') }}
            </h4>
            <ul class="mt-3 space-y-3">
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-red-900/40 text-red-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-bell"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Payment reminders') }}</strong> {{ __('— invoices due, overdue notices, renewal alerts') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-orange-900/40 text-orange-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-key"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Password recovery') }}</strong> {{ __('— clients cannot reset their portal password') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-blue-900/40 text-blue-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-envelope"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Welcome emails') }}</strong> {{ __('— sent after sign-up, with the link to the client area') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 border-b border-gray-800 pb-3">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-purple-900/40 text-purple-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-user-shield"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Admin alerts') }}</strong> {{ __('— new signup, cancellation, or payment received notifications') }}</span>
                </li>
                <li class="flex items-start gap-3 text-sm text-gray-400 pb-1">
                    <span class="mt-0.5 w-6 h-6 rounded-full bg-gray-700/60 text-gray-400 flex items-center justify-center flex-shrink-0 text-xs">
                        <i class="fa-solid fa-server"></i>
                    </span>
                    <span><strong class="text-gray-200">{{ __('Suspension notices') }}</strong> {{ __('— automated warnings before host suspension') }}</span>
                </li>
            </ul>
        </div>

        {{-- Brevo recommendation --}}
        <div class="bg-gradient-to-br from-blue-950/60 to-indigo-950/40 border border-blue-800/40 rounded-2xl px-6 py-5">
            <div class="flex items-center gap-2 mb-3">
                <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                <span class="text-xs font-bold text-blue-300 uppercase tracking-widest">{{ __('Recommended Provider') }}</span>
            </div>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-paper-plane text-lg"></i>
                </div>
                <div>
                    <p class="text-white font-bold text-sm">Brevo</p>
                    <p class="text-blue-300 text-xs">{{ __('300 emails/day free') }}</p>
                </div>
            </div>
            <ul class="space-y-2 text-xs text-gray-400 mb-4">
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400 text-xs"></i> {{ __('No credit card to start') }}</li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400 text-xs"></i> {{ __('High deliverability, SPF/DKIM included') }}</li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400 text-xs"></i> {{ __('Real-time delivery dashboard') }}</li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-400 text-xs"></i> {{ __('Works perfectly on port 587 (TLS)') }}</li>
            </ul>
            <div class="bg-gray-950/60 border border-gray-700/40 rounded-xl px-4 py-3 text-xs space-y-1.5 text-gray-400 font-mono mb-4">
                <p><span class="text-gray-600">{{ __('Host') }}</span>  <span class="text-white">smtp-relay.brevo.com</span></p>
                <p><span class="text-gray-600">{{ __('Port') }}</span>  <span class="text-white">587</span></p>
                <p><span class="text-gray-600">{{ __('User') }}</span>  <span class="text-white">{{ __('your Brevo SMTP login') }}</span></p>
                <p><span class="text-gray-600">{{ __('Pass') }}</span>  <span class="text-white">{{ __('your Brevo SMTP key') }}</span></p>
            </div>
            <p class="text-xs text-gray-500">{{ __('Sign up at') }} <strong class="text-blue-400">brevo.com</strong> {{ __('→ go to') }} <em>{{ __('SMTP & API → SMTP') }}</em> {{ __('→ create credentials → paste them here.') }}</p>
        </div>

        {{-- Port reference --}}
        <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-6 py-5">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">{{ __('Port Reference') }}</h4>
            <div class="overflow-x-auto"><table class="w-full text-xs text-gray-400">
                <thead><tr class="border-b border-gray-800 text-gray-600 text-left">
                    <th class="pb-2">{{ __('Port') }}</th><th class="pb-2">{{ __('Encryption') }}</th><th class="pb-2">{{ __('Use when') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-800">
                    <tr><td class="py-2 font-mono text-white">25</td><td class="py-2">{{ __('None') }}</td><td class="py-2">{{ __('Server-to-server (often blocked)') }}</td></tr>
                    <tr><td class="py-2 font-mono text-white">465</td><td class="py-2">SSL</td><td class="py-2">{{ __('Implicit SSL (legacy)') }}</td></tr>
                    <tr><td class="py-2 font-mono text-emerald-400">587</td><td class="py-2 text-emerald-400">TLS</td><td class="py-2 text-emerald-400">{{ __('Recommended (STARTTLS)') }}</td></tr>
                    <tr><td class="py-2 font-mono text-white">2525</td><td class="py-2">TLS</td><td class="py-2">{{ __('Alternative if 587 is blocked') }}</td></tr>
                </tbody>
            </table></div>
        </div>

    </div>
</div>
@endsection
