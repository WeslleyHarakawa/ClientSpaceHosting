@extends('layouts.admin')
@section('header', __('Payment Gateways'))
@section('content')

@php
$base = rtrim(config('app.url', url('/')), '/');
$wh = ['paypal' => $base . '/webhooks/paypal'];
@endphp

<style>
.toggle-track  { transition: background .2s; }
.toggle-thumb  { transition: transform .2s; }
input:checked ~ .toggle-track  { background: var(--gw-color, #635bff); }
input:checked ~ .toggle-track ~ .toggle-thumb { transform: translateX(24px); }
.guide-step { display: flex; gap: 12px; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,.04); }
.guide-step:last-child { border-bottom: none; }
.step-num { flex-shrink: 0; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
</style>

<div class="w-full max-w-7xl">

@if(session('success'))
<div class="mb-6 flex items-center gap-2.5 px-5 py-3.5 bg-emerald-900/30 border border-emerald-800/60 text-emerald-300 rounded-xl text-sm">
    <i class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
    {{ session('success') }}
</div>
@endif

{{-- Stripe belongs to ClientSpace Pro --}}
<div class="flex items-center justify-between bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-5 mb-6">
    <div class="flex items-center gap-4">
        <i class="fa-brands fa-stripe text-[42px] text-[#635bff]"></i>
        <div>
            <p class="text-base font-bold text-white leading-snug">Stripe <span class="ml-2 text-[10px] font-bold bg-blue-600 text-white rounded px-1.5 py-0.5 align-middle">PRO</span></p>
            <p class="text-sm text-gray-400 mt-0.5">{{ __('Credit & debit cards, Apple Pay, Google Pay') }}</p>
        </div>
    </div>
    @if(\App\Support\License::opens('admin.pro.stripe'))
        <a href="{{ route('admin.pro.stripe') }}" class="bg-[#635bff] hover:bg-[#4e46e5] text-white text-sm font-semibold px-5 py-2.5 rounded-xl">{{ __('Set up') }}</a>
    @else
        <a href="{{ route('admin.settings.license') }}" class="bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">{{ __('Upgrade to Pro') }}</a>
    @endif
</div>

{{-- ── PAYPAL ───────────────────────────────────────────────────────── --}}
<div>
<form method="POST" action="{{ route('admin.settings.update') }}">
@csrf
<input type="hidden" name="_tab" value="paypal">

<div class="grid grid-cols-3 gap-8 items-start">
  <div class="col-span-2 space-y-5">

    <div class="flex items-center justify-between bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-5">
      <div class="flex items-center gap-4">
        <i class="fa-brands fa-paypal text-[42px] text-[#009cde]"></i>
        <div>
          <p class="text-base font-bold text-white leading-snug">{{ __('PayPal Checkout') }}</p>
          <p class="text-sm text-gray-400 mt-0.5">{{ __('PayPal balance, cards & Pay Later') }}</p>
        </div>
      </div>
      <label class="flex items-center gap-3 cursor-pointer select-none">
        <span class="text-sm text-gray-400">{{ $paypal_enabled ? 'Enabled' : 'Disabled' }}</span>
        <div class="relative w-12 h-6">
          <input type="checkbox" name="paypal_enabled" value="1" {{ $paypal_enabled ? 'checked' : '' }} class="peer sr-only">
          <div class="toggle-track absolute inset-0 rounded-full bg-gray-700" style="--gw-color:#009cde"></div>
          <div class="toggle-thumb absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow peer-checked:[transform:translateX(24px)]"></div>
        </div>
      </label>
    </div>

    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-5">
      <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ __('API Credentials') }}</p>
      <div class="grid grid-cols-1 gap-5">
        <div class="space-y-2">
          <label class="block text-xs font-semibold text-gray-400">{{ __('Client ID') }}</label>
          <input type="text" name="paypal_client_id" value="{{ $paypal_client_id }}" placeholder="{{ __('AXxx…') }}"
            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm font-mono placeholder-gray-700 focus:outline-none focus:ring-2 focus:ring-[#009cde]/60 transition">
        </div>
        <div class="space-y-2">
          <label class="block text-xs font-semibold text-gray-400">{{ __('Secret Key') }}</label>
          <input type="password" name="paypal_secret" autocomplete="new-password" placeholder="{{ $paypal_secret ? '••••••••••••••••' : __('EKxx…') }}"
            class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm font-mono placeholder-gray-700 focus:outline-none focus:ring-2 focus:ring-[#009cde]/60 transition">
        </div>
        <div class="space-y-2">
          <label class="block text-xs font-semibold text-gray-400">{{ __('Environment') }}</label>
          <select name="paypal_mode" class="w-full bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#009cde]/60 transition">
            <option value="live" {{ $paypal_mode==='live' ? 'selected' : '' }}>{{ __('Live — Production') }}</option>
            <option value="sandbox" {{ $paypal_mode==='sandbox' ? 'selected' : '' }}>{{ __('Sandbox — Testing') }}</option>
          </select>
        </div>
      </div>
    </div>

    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-5 space-y-3">
      <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ __('Webhook Endpoint') }}</p>
      <div class="flex items-center gap-3 bg-gray-950 border border-gray-700/40 rounded-xl px-4 py-2.5">
        <code class="text-emerald-400 text-xs flex-1 break-all">{{ $wh['paypal'] }}</code>
        <button type="button" onclick="navigator.clipboard.writeText('{{ $wh['paypal'] }}')" title="{{ __('Copy') }}"
          class="text-gray-600 hover:text-gray-300 transition flex-shrink-0"><i class="fa-regular fa-copy text-sm"></i></button>
      </div>
      <p class="text-xs text-gray-600 leading-relaxed">{{ __('Required events:') }} <code class="text-gray-500">PAYMENT.CAPTURE.COMPLETED</code> · <code class="text-gray-500">PAYMENT.CAPTURE.DENIED</code></p>
    </div>

    <div class="flex justify-end pt-1">
      <button type="submit" class="bg-[#009cde] hover:bg-[#007bb5] text-white px-7 py-2.5 rounded-xl font-semibold text-sm transition">
        {{ __('Save PayPal Settings') }}
      </button>
    </div>
  </div>

  <div class="col-span-1 sticky top-6">
    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-6 py-5">
      <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-4">{{ __('How to get your keys') }}</p>
      <div>
        <div class="guide-step">
          <div class="step-num bg-[#009cde]/15 text-[#009cde]">1</div>
          <p class="text-sm text-gray-300 leading-relaxed">{{ __('Log in to') }} <a href="https://developer.paypal.com/dashboard/" target="_blank" class="text-[#009cde] hover:underline font-medium">developer.paypal.com</a> {{ __('with your PayPal Business account.') }}</p>
        </div>
        <div class="guide-step">
          <div class="step-num bg-[#009cde]/15 text-[#009cde]">2</div>
          <p class="text-sm text-gray-300 leading-relaxed">{{ __('Go to') }} <strong class="text-white font-medium">{{ __('Apps & Credentials → Create App') }}</strong>{{ __('. Choose a name and set type to') }} <em>{{ __('Merchant') }}</em>.</p>
        </div>
        <div class="guide-step">
          <div class="step-num bg-[#009cde]/15 text-[#009cde]">3</div>
          <p class="text-sm text-gray-300 leading-relaxed">{{ __('Switch to') }} <strong class="text-white font-medium">{{ __('Live') }}</strong> {{ __('at the top. Copy your') }} <strong class="text-white font-medium">{{ __('Client ID') }}</strong> and <strong class="text-white font-medium">{{ __('Secret') }}</strong>.</p>
        </div>
        <div class="guide-step">
          <div class="step-num bg-[#009cde]/15 text-[#009cde]">4</div>
          <p class="text-sm text-gray-300 leading-relaxed">{{ __('Paste both here and save: the webhook is created for you.') }}</p>
        </div>
        <div class="guide-step">
          <div class="step-num bg-[#009cde]/15 text-[#009cde]">5</div>
          <p class="text-sm text-gray-300 leading-relaxed">A <strong class="text-white font-medium">{{ __('Business account') }}</strong> {{ __('is required — personal PayPal accounts don\'t have REST API access.') }}</p>
        </div>
      </div>
      <div class="mt-4 pt-4 border-t border-gray-800 flex flex-col gap-2">
        <a href="https://developer.paypal.com/api/rest/" target="_blank" class="flex items-center gap-2 text-xs text-[#009cde] hover:text-[#00b5ff] transition">
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> {{ __('PayPal REST API Docs') }}
        </a>
        <a href="https://developer.paypal.com/api/rest/webhooks/" target="_blank" class="flex items-center gap-2 text-xs text-[#009cde] hover:text-[#00b5ff] transition">
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> {{ __('Webhooks Reference') }}
        </a>
      </div>
    </div>
  </div>
</div>
</form>
</div>

</div>
@endsection
