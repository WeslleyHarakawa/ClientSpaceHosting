@extends('layouts.admin')
@section('header', __('Licence'))
@section('content')

@php
    $pro = \App\Support\License::pro();
@endphp

<div class="w-full max-w-3xl space-y-6">
    @foreach(['success' => 'bg-emerald-900/30 border-emerald-800/60 text-emerald-300', 'error' => 'bg-red-900/30 border-red-800/60 text-red-300'] as $name => $colors)
        @if(session($name))<div class="px-5 py-3.5 border rounded-xl text-sm {{ $colors }}">{{ session($name) }}</div>@endif
    @endforeach

    @if(! session('error') && $key !== '' && ($problem = \App\Models\Setting::get('license_error', '')) !== '')
        <div class="px-5 py-3.5 border rounded-xl text-sm bg-red-900/30 border-red-800/60 text-red-300">{{ __('The last licence check failed: :error', ['error' => $problem]) }}</div>
    @endif

    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 flex items-center justify-between">
        <div>
            <p class="text-lg font-bold text-white">{{ $pro ? 'ClientSpace Pro' : 'ClientSpace Community' }}</p>
            <p class="text-sm text-gray-400 mt-1">
                {{ \App\Support\License::summary() }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pro ? 'bg-emerald-900/40 text-emerald-300' : 'bg-gray-800 text-gray-400' }}">{{ $pro ? 'PRO' : 'COMMUNITY' }}</span>
    </div>

    @if($pro && ! empty($data['billing']))
    @php
        $billing = $data['billing'];
        $date = fn ($time) => date(\App\Models\Setting::dateFormat(), $time);
        $last = $billing['payments'][0] ?? null;
    @endphp
    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-5 sm:px-7 py-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-white font-bold">{{ __('Subscription') }}</p>
            <a href="{{ config('clientspace.pro_url') }}" target="_blank" rel="noopener" class="bg-gray-800 hover:bg-gray-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl">{{ __('Manage subscription') }}</a>
        </div>
        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-5 text-sm">
            @foreach([
                __('Plan') => $data['plan'] === 'year' ? __('Yearly') : __('Monthly'),
                __('Amount') => $last ? 'US$ '.$last['amount'] : '—',
                ($billing['cancelled'] ? __('Pro until') : __('Next payment')) => $date($data['until']),
                __('Payment method') => ['paypal' => 'PayPal', 'stripe' => 'Stripe'][$billing['provider']] ?? $billing['provider'],
                __('Subscribed on') => $date($billing['since']),
                __('Licence key') => 'CSP-…-'.substr($key, -5),
            ] as $label => $value)
            <div><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="text-white font-semibold mt-1">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if($billing['payments'])
        <table class="w-full text-sm text-left">
            <caption class="text-left text-xs text-gray-500 pb-2">{{ __('Payments') }}</caption>
            <tr class="text-xs text-gray-500 border-b border-gray-800"><th class="py-2 font-semibold">{{ __('Date') }}</th><th class="py-2 font-semibold text-right">{{ __('Amount') }}</th></tr>
            @foreach($billing['payments'] as $payment)
            <tr class="border-b border-gray-800/50 text-gray-300"><td class="py-2">{{ $date($payment['date']) }}</td><td class="py-2 text-right">US$ {{ $payment['amount'] }}</td></tr>
            @endforeach
        </table>
        @endif
        <p class="text-xs text-gray-500">{{ __('Cancel or move the licence in your account at clientspace.info. For an invoice with your company data, write to hello@clientspace.info.') }}</p>
    </div>
    @endif

    @if(! $pro)
    <div class="bg-gray-900/50 border border-blue-800/60 rounded-2xl px-7 py-6 space-y-4">
        <p class="text-white font-bold">{{ __('Upgrade to Pro') }}</p>
        <ul class="text-sm text-gray-300 list-disc pl-5 space-y-1">
            <li>{{ __('More than one CloudPanel server') }}</li>
            <li>{{ __('Stripe: cards, Apple Pay and Google Pay') }}</li>
            <li>{{ __('Disk space limit per plan, with warnings to the client') }}</li>
            <li>{{ __('Services catalogue for your invoices') }}</li>
            <li>{{ __('White label: your name and logo') }}</li>
        </ul>
        <div class="flex flex-wrap gap-3">
            <a href="{{ config('clientspace.pro_url') }}?domain={{ urlencode(\App\Support\License::domain()) }}" target="_blank" rel="noopener" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl">{{ __('Buy Pro') }}</a>
        </div>
    </div>
    @endif

    <div class="bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-4">
        <form method="POST" action="{{ route('admin.settings.license.activate') }}" class="space-y-3">
            @csrf
            <label class="block text-xs font-semibold text-gray-400" for="key">{{ __('Licence key') }}</label>
            <div class="flex gap-3">
                <input id="key" name="key" autocomplete="off" placeholder="{{ $key === '' ? 'CSP-XXXXX-XXXXX-XXXXX-XXXXX' : 'CSP-•••••-•••••-•••••-'.substr($key, -5) }}" required maxlength="40" class="flex-1 bg-gray-950 border border-gray-700/60 text-white rounded-xl px-4 py-2.5 text-sm font-mono">
                <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 rounded-xl">{{ __('Activate') }}</button>
            </div>
            <p class="text-xs text-gray-500">{{ __('This installation is :domain. A key works on one installation: one domain and one IP address.', ['domain' => \App\Support\License::domain()]) }}</p>
        </form>
        @if($key !== '')
        <div class="flex gap-4 text-xs">
            <form method="POST" action="{{ route('admin.settings.license.refresh') }}">@csrf<button class="text-blue-400 hover:underline">{{ __('Check now') }}</button></form>
            <form method="POST" action="{{ route('admin.settings.license.remove') }}">@csrf<button class="text-gray-500 hover:text-red-400">{{ __('Remove the key') }}</button></form>
        </div>
        @endif
    </div>
</div>
@endsection
