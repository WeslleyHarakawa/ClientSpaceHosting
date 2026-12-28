@extends('layouts.admin')
@section('header', __('Dashboard'))
@section('header_actions')
<div class="flex flex-wrap items-center justify-end gap-3">
    <form action="{{ route('admin.subscriptions.sync.all') }}" method="POST" onsubmit="this.querySelector('button').disabled = true; this.querySelector('i').classList.add('fa-spin')">
        @csrf
        <button title="{{ __('Import the sites that exist in CloudPanel but not here') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-lg transition-all duration-200 shadow-lg shadow-blue-600/25 hover:shadow-blue-500/40 disabled:opacity-60">
            <i class="fa-solid fa-rotate"></i>
            {{ __('Sync with CP') }}
        </button>
    </form>
    <a href="{{ route('admin.clients.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-lg transition-all duration-200 shadow-lg shadow-blue-600/25 hover:shadow-blue-500/40">
        <i class="fa-solid fa-user-plus"></i>
        {{ __('Add Client') }}
    </a>
    <a href="{{ route('admin.subscriptions.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-lg transition-all duration-200 shadow-lg shadow-blue-600/25 hover:shadow-blue-500/40">
        <i class="fa-solid fa-plus"></i>
        {{ __('Add Subscription') }}
    </a>
</div>
@endsection
@section('content')
@include('partials.auto-sync')
@if($attention)
<div class="mb-8 p-6 bg-amber-950/30 border border-amber-800/50 rounded-xl">
    <h3 class="text-sm font-bold text-amber-300 mb-3">{{ __('Needs your attention') }}</h3>
    <ul class="space-y-2 text-sm">
        @foreach($attention as $item)
            <li><a href="{{ $item['url'] }}" class="text-gray-200 hover:text-white hover:underline">{{ $item['text'] }} <span class="text-amber-400">→</span></a></li>
        @endforeach
    </ul>
</div>
@endif
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <a href="{{ route('admin.subscriptions.index', ['status' => 'Active']) }}" class="block transition hover:brightness-125 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-500 p-6 bg-blue-950/50 rounded-xl border border-blue-900"><p class="text-xs font-bold text-blue-400 uppercase tracking-wider">{{ __('Active Subscriptions') }}</p><h3 class="text-3xl font-black text-white mt-2">{{ $totalSubscriptions }}</h3></a>
    <a href="{{ route('admin.mrr') }}" class="block transition hover:brightness-125 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-500 p-6 bg-green-950/50 rounded-xl border border-green-900"><p class="text-xs font-bold text-green-400 uppercase tracking-wider">MRR</p><h3 class="text-3xl font-black text-white mt-2">{{ \App\Models\Setting::money($mrr) }}</h3></a>
    <a href="{{ route('admin.servers.index') }}" class="block transition hover:brightness-125 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-500 p-6 bg-purple-950/50 rounded-xl border border-purple-900"><p class="text-xs font-bold text-purple-400 uppercase tracking-wider">{{ __('Servers') }}</p><h3 class="text-3xl font-black text-white mt-2">{{ $totalServers }}</h3></a>
    <a href="{{ route('admin.clients.index') }}" class="block transition hover:brightness-125 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-500 p-6 bg-orange-950/50 rounded-xl border border-orange-900"><p class="text-xs font-bold text-orange-400 uppercase tracking-wider">{{ __('Total Clients') }}</p><h3 class="text-3xl font-black text-white mt-2">{{ $totalClients }}</h3></a>
</div>
<h3 class="text-lg font-bold text-white mb-4">{{ __('Recent Activity') }}</h3>
@if($recentSubs->count())
<div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="border-b border-gray-800"><th class="py-2 text-left text-gray-400">{{ __('Client') }}</th><th class="py-2 text-left text-gray-400">{{ __('Domain') }}</th><th class="py-2 text-left text-gray-400">{{ __('Plan') }}</th><th class="py-2 text-left text-gray-400">{{ __('Status') }}</th></tr></thead>
<tbody>@foreach($recentSubs as $sub)<tr class="border-b border-gray-800/50"><td class="py-3"><a href="{{ route('admin.clients.show', $sub->user_id) }}" class="text-blue-400 hover:text-blue-300 font-semibold">{{ $sub->user->name ?? 'N/A' }}</a></td><td class="py-3"><a href="https://{{ $sub->domain }}" target="_blank" class="text-blue-400 hover:text-blue-300 transition-colors flex items-center gap-1">{{ $sub->domain }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i></a></td><td class="py-3"><a href="{{ route('admin.plans.show', $sub->plan_id) }}" class="hover:text-blue-400 hover:underline transition font-semibold text-gray-200">{{ $sub->plan->name ?? 'N/A' }}</a></td><td class="py-3"><span class="px-2 py-1 rounded-full text-xs font-bold {{ $sub->status == 'Active' ? 'bg-green-900 text-green-300' : ($sub->status == 'Suspended' ? 'bg-red-900 text-red-300' : 'bg-yellow-900 text-yellow-300') }}">{{ __($sub->status) }}</span></td></tr>@endforeach</tbody></table></div>
@else<p class="text-gray-500">{{ __('No activity yet.') }}</p>@endif
@endsection
