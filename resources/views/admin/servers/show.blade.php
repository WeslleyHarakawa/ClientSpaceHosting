@extends('layouts.admin')
@section('header', __('Server Profile') . ': ' . $server->name)
@section('content')
<div class="mb-8">
    <a href="{{ route('admin.servers.index') }}" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-2 text-sm font-bold uppercase tracking-wider">
        <i class="fa-solid fa-arrow-left"></i> {{ __('Back to Servers') }}
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Server Details Card -->
    <div class="lg:col-span-1 space-y-6">
        <!-- Server Statistics -->
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 uppercase tracking-widest">{{ __('Server Statistics') }}</h3>
            <div class="grid grid-cols-2 gap-4">
                <div class="p-4 bg-gray-950/50 rounded-xl border border-gray-800">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Domains') }}</p>
                    <h3 class="text-2xl font-black text-white mt-1">{{ $subscriptions->count() }}</h3>
                </div>
                <div class="p-4 bg-gray-950/50 rounded-xl border border-gray-800">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Clients') }}</p>
                    <h3 class="text-2xl font-black text-white mt-1">{{ $clients->count() }}</h3>
                </div>
            </div>
        </div>

        <!-- General Info -->
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-white">{{ __('General Info') }}</h3>
                <a href="{{ route('admin.servers.edit', $server) }}" class="text-blue-400 hover:text-blue-300 transition">
                    <i class="fa-solid fa-pencil"></i>
                </a>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Server Name') }}</label>
                    <p class="text-xl font-black text-white">{{ $server->name }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('IP / Hostname') }}</label>
                    <p class="text-sm font-mono text-blue-400 bg-gray-950 px-2 py-1.5 rounded border border-gray-800">{{ $server->hostname_or_ip }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Base Domain') }}</label>
                    <p class="text-sm font-mono text-gray-300">{{ $server->base_domain ?: '—' }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('SSH Username') }}</label>
                    <p class="text-sm font-mono text-gray-300">{{ $server->ssh_user ?: 'root' }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('SSH Port') }}</label>
                    <p class="text-sm font-mono text-gray-300">{{ $server->ssh_port ?: 22 }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Status') }}</label>
                    @if(! \App\Support\Host::available($server))
                        <a href="{{ route('admin.settings.license') }}" title="{{ \App\Support\Host::unavailable() }}" class="inline-flex items-center w-max gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-yellow-900/30 text-yellow-400 border border-yellow-800/50 hover:underline">
                            <i class="fa-solid fa-lock"></i> {{ __('Needs Pro') }}
                        </a>
                    @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest {{ $server->is_active ? 'bg-emerald-900/30 text-emerald-400 border border-emerald-800/50' : 'bg-rose-900/30 text-rose-400 border border-rose-800/50' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $server->is_active ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                        {{ $server->is_active ? 'Online' : 'Offline' }}
                    </span>
                    @endif
                    @if($server->is_default)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-yellow-900/30 text-yellow-400 border border-yellow-800/50 ml-1">
                            <i class="fa-solid fa-star"></i> {{ __('Default') }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Subscriptions & Clients Tabs -->
    <div class="lg:col-span-2" x-data="{ tab: new URLSearchParams(window.location.search).get('tab') || 'domains' }">
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <!-- Tabs Navigation -->
            <div class="flex border-b border-gray-800 mb-6 gap-6">
                <button @click="tab = 'domains'" :class="tab === 'domains' ? 'border-blue-500 text-white font-bold' : 'border-transparent text-gray-400 hover:text-gray-200'" class="pb-3 border-b-2 transition text-sm flex items-center gap-2 focus:outline-none">
                    <i class="fa-solid fa-globe"></i> {{ __('Hosted Domains (') }}{{ $subscriptions->count() }})
                </button>
                <button @click="tab = 'clients'" :class="tab === 'clients' ? 'border-blue-500 text-white font-bold' : 'border-transparent text-gray-400 hover:text-gray-200'" class="pb-3 border-b-2 transition text-sm flex items-center gap-2 focus:outline-none">
                    <i class="fa-solid fa-users"></i> {{ __('Assigned Clients (') }}{{ $clients->count() }})
                </button>
            </div>

            <!-- Tab Content: Hosted Domains -->
            <div x-show="tab === 'domains'">
                @if($subscriptions->count())
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-800">
                            <th class="py-3 text-left text-gray-400">{{ __('Domain') }}</th>
                            <th class="py-3 text-left text-gray-400">{{ __('Client') }}</th>
                            <th class="py-3 text-left text-gray-400">{{ __('Plan') }}</th>
                            <th class="py-3 text-left text-gray-400">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($subscriptions as $sub)
                    <tr class="border-b border-gray-800/50 hover:bg-gray-800/20 transition group">
                        <td class="py-4 font-mono font-bold text-white">
                            <a href="https://{{ $sub->domain }}" target="_blank" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-1">
                                {{ $sub->domain }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        </td>
                        <td class="py-4">
                            @if($sub->user)
                                <a href="{{ route('admin.clients.show', $sub->user_id) }}" class="font-bold text-gray-300 hover:text-blue-400 transition">{{ $sub->user->name }}</a>
                            @else
                                <span class="text-gray-500">{{ __('N/A') }}</span>
                            @endif
                        </td>
                        <td class="py-4 text-gray-300">
                            {{ $sub->plan->name ?? 'N/A' }}
                        </td>
                        <td class="py-4">
                            <span class="px-2 py-1 rounded-full text-xs font-bold {{ $sub->status == 'Active' ? 'bg-green-900 text-green-300' : 'bg-red-900 text-red-300' }}">
                                {{ __($sub->status) }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @else
                <div class="py-12 text-center">
                    <i class="fa-solid fa-globe text-4xl text-gray-800 mb-4 block"></i>
                    <p class="text-gray-500">{{ __('No domains provisioned on this server yet.') }}</p>
                </div>
                @endif
            </div>

            <!-- Tab Content: Assigned Clients -->
            <div x-show="tab === 'clients'" style="display: none;">
                @if($clients->count())
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-800">
                            <th class="py-3 text-left text-gray-400">{{ __('Name') }}</th>
                            <th class="py-3 text-left text-gray-400">{{ __('Email') }}</th>
                            <th class="py-3 text-left text-gray-400">{{ __('Company') }}</th>
                            <th class="py-3 text-right text-gray-400">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($clients as $client)
                    <tr class="border-b border-gray-800/50 hover:bg-gray-800/20 transition group">
                        <td class="py-4 font-bold text-white">
                            <a href="{{ route('admin.clients.show', $client->id) }}" class="hover:text-blue-400 transition">{{ $client->name }}</a>
                        </td>
                        <td class="py-4 text-gray-400">
                            {{ $client->email }}
                        </td>
                        <td class="py-4 text-gray-500 italic">
                            {{ $client->company ?: '—' }}
                        </td>
                        <td class="py-4 text-right">
                            <a href="{{ route('admin.clients.show', $client->id) }}" class="text-gray-500 hover:text-white transition">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @else
                <div class="py-12 text-center">
                    <i class="fa-solid fa-users text-4xl text-gray-800 mb-4 block"></i>
                    <p class="text-gray-500">{{ __('No clients assigned to this server yet.') }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
