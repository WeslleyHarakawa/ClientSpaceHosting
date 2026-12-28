@extends('layouts.admin')
@section('header', __('Settings'))
@section('content')
<div class="space-y-12">
    <!-- Main Settings Form -->
    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-12 pb-12">
        @csrf
        
        <!-- General Settings -->
        <section id="general" class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 12h7.5"/></svg>
                </div>
                {{ __('General Settings') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Currency') }}</label>
                    <select name="currency" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 focus:border-transparent transition">
                        <option value="EUR" {{ $currency == 'EUR' ? 'selected' : '' }}>{{ __('EUR (€)') }}</option>
                        <option value="USD" {{ $currency == 'USD' ? 'selected' : '' }}>{{ __('USD ($)') }}</option>
                        <option value="GBP" {{ $currency == 'GBP' ? 'selected' : '' }}>{{ __('GBP (£)') }}</option>
                        <option value="BRL" {{ ($currency ?? '') == 'BRL' ? 'selected' : '' }}>{{ __('BRL (R$)') }}</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Default Country Code') }}</label>
                    <input type="text" name="country" value="{{ $country }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 focus:border-transparent transition" placeholder="{{ __('e.g. PT') }}">
                </div>
            </div>
        </section>

        <!-- SMTP Settings -->
        <section id="smtp" class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600/20 text-purple-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                </div>
                {{ __('SMTP Settings') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('SMTP Host') }}</label>
                    <input type="text" name="smtp_host" value="{{ $smtp_host }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-purple-600 transition" placeholder="smtp.mailtrap.io">
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('SMTP Port') }}</label>
                    <input type="text" name="smtp_port" value="{{ $smtp_port }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-purple-600 transition" placeholder="587">
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('SMTP Username') }}</label>
                    <input type="text" name="smtp_user" value="{{ $smtp_user }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-purple-600 transition">
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('SMTP Password') }}</label>
                    <input type="password" name="smtp_pass" value="{{ $smtp_pass }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-purple-600 transition">
                </div>
            </div>
        </section>

        <!-- Cloudflare Settings -->
        <section id="cloudflare" class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-600/20 text-orange-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2.25 15a4.5 4.5 0 0 0 4.5 4.5H18a3.75 3.75 0 0 0 1.332-7.257 3 3 0 0 0-3.758-3.848 5.25 5.25 0 0 0-10.233 2.33A4.502 4.502 0 0 0 2.25 15Z"/></svg>
                </div>
                {{ __('Cloudflare Integration') }}
            </h3>
            <div class="space-y-2 max-w-xl">
                <label class="block text-sm font-bold text-gray-400">{{ __('Cloudflare API Token') }}</label>
                <input type="password" name="cloudflare_token" value="{{ $cloudflare_token }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-orange-600 transition" placeholder="{{ __('Enter your Cloudflare API Token') }}">
                <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mt-2">{{ __('Required for automated DNS provisioning and SSL certificate validation.') }}</p>
            </div>
        </section>

        <!-- Payment Gateways -->
        <section id="payments" class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600/20 text-emerald-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                </div>
                {{ __('Payment Gateways') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                <!-- Stripe -->
                <div class="space-y-6">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="px-2 py-0.5 rounded bg-blue-500 text-[10px] font-black uppercase text-white">Stripe</div>
                        <h4 class="text-sm font-bold text-white uppercase tracking-widest">{{ __('Configuration') }}</h4>
                    </div>
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Publishable Key') }}</label>
                            <input type="text" name="stripe_key" value="{{ $stripe_key ?? '' }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Secret Key') }}</label>
                            <input type="password" name="stripe_secret" value="{{ $stripe_secret ?? '' }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                    </div>
                </div>
                <!-- PayPal -->
                <div class="space-y-6">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="px-2 py-0.5 rounded bg-amber-500 text-[10px] font-black uppercase text-white">PayPal</div>
                        <h4 class="text-sm font-bold text-white uppercase tracking-widest">{{ __('Configuration') }}</h4>
                    </div>
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Client ID') }}</label>
                            <input type="text" name="paypal_client_id" value="{{ $paypal_client_id ?? '' }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-amber-500 transition">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Secret Key') }}</label>
                            <input type="password" name="paypal_secret" value="{{ $paypal_secret ?? '' }}" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-amber-500 transition">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex justify-end sticky bottom-8 z-10">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-4 rounded-2xl shadow-2xl shadow-blue-600/30 transition text-sm font-bold uppercase tracking-widest transform hover:-translate-y-1 active:scale-95 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="m4.5 12.75 6 6 9-13.5"/></svg>
                {{ __('Save All Global Settings') }}
            </button>
        </div>
    </form>

    <hr class="border-gray-800">

    <!-- Page Templates -->
    <section id="templates" class="space-y-12 pb-20">
        <div class="flex items-center gap-4 mb-8">
            <div class="w-12 h-12 rounded-2xl bg-cyan-600/20 text-cyan-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5"/></svg>
            </div>
            <div>
                <h3 class="text-2xl font-black text-white tracking-tight">{{ __('Page Templates') }}</h3>
                <p class="text-sm text-gray-400 uppercase tracking-wider font-bold">{{ __('Customize the default HTML environments') }}</p>
            </div>
        </div>

        <!-- Default Homepage -->
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm">
            <h4 class="text-lg font-bold text-white mb-2">{{ __('Default Hosting Homepage') }}</h4>
            <p class="text-sm text-gray-500 mb-6">{{ __('This template is deployed as') }} <code class="text-blue-400 font-bold bg-blue-900/20 px-1.5 py-0.5 rounded">index.html</code> {{ __('for all new non-WordPress accounts.') }}</p>
            
            <form action="{{ route('admin.settings.updateHomepage') }}" method="POST" class="space-y-4">
                @csrf
                <div class="relative">
                    <textarea name="homepage_html" rows="12" class="w-full bg-gray-950 border border-gray-700/50 text-gray-300 rounded-xl px-5 py-4 text-xs font-mono leading-relaxed focus:ring-2 focus:ring-blue-600 transition" spellcheck="false">{{ $homepageHtml }}</textarea>
                </div>
                <div class="flex items-center gap-6">
                    <button type="submit" class="bg-blue-600/20 hover:bg-blue-600 text-blue-400 hover:text-white border border-blue-600/30 px-6 py-2.5 rounded-xl transition text-xs font-bold uppercase tracking-widest">{{ __('Update Homepage') }}</button>
                    <a href="/default-index.html" target="_blank" class="text-[10px] font-black text-gray-500 hover:text-blue-400 uppercase tracking-widest transition flex items-center gap-2">
                        {{ __('Preview Current') }}
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                    </a>
                </div>
            </form>
        </div>

        <!-- Suspended Page -->
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm border-l-4 border-l-rose-600">
            <h4 class="text-lg font-bold text-white mb-2 text-rose-400">{{ __('Suspended Site Notice') }}</h4>
            <p class="text-sm text-gray-500 mb-6 font-medium">{{ __('Displayed when an account status is set to') }} <span class="text-rose-400 font-bold uppercase tracking-tighter">{{ __('Suspended') }}</span>.</p>
            
            <form action="{{ route('admin.settings.updateSuspended') }}" method="POST" class="space-y-4">
                @csrf
                <div class="relative">
                    <textarea name="suspended_html" rows="12" class="w-full bg-gray-950 border border-gray-700/50 text-gray-300 rounded-xl px-5 py-4 text-xs font-mono leading-relaxed focus:ring-2 focus:ring-rose-600 transition" spellcheck="false">{{ $suspendedHtml }}</textarea>
                </div>
                <div class="flex items-center gap-6">
                    <button type="submit" class="bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-600/30 px-6 py-2.5 rounded-xl transition text-xs font-bold uppercase tracking-widest">{{ __('Update Suspended Page') }}</button>
                    <a href="/suspended-index.html" target="_blank" class="text-[10px] font-black text-gray-500 hover:text-rose-400 uppercase tracking-widest transition flex items-center gap-2">
                        {{ __('Preview Current') }}
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                    </a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
