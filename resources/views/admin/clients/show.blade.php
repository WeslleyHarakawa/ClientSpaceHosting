@extends('layouts.admin')
@section('header', $client->name)
@section('content')
<div class="flex items-center justify-between mb-6">
    <a href="{{ route('admin.clients.index') }}" class="text-blue-400 hover:text-blue-300 text-sm inline-block">{{ __('← Back to Clients') }}</a>
    <a href="{{ route('admin.clients.edit', $client) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition font-semibold flex items-center gap-2">
        <i class="fa-solid fa-pen text-xs"></i>
        <span>{{ __('Edit Client') }}</span>
    </a>
</div>

<!-- CloudPanel Access -->
<div class="mb-6 bg-gradient-to-br from-blue-900/20 to-indigo-900/10 border border-blue-800/30 rounded-xl p-6"
     x-data="{ showPw: false, copied: '' }">
    <h3 class="font-bold text-white mb-4 flex items-center gap-2">
        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15a4.5 4.5 0 0 0 4.5 4.5H18a3.75 3.75 0 0 0 1.332-7.257 3 3 0 0 0-3.758-3.848 5.25 5.25 0 0 0-10.233 2.33A4.502 4.502 0 0 0 2.25 15Z"/></svg>
        {{ __('CloudPanel Hosting Access') }}
    </h3>

    @if($client->cp_username)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Login URL') }}</div>
                <a href="{{ config('clientspace.cloudpanel_url') }}/login" target="_blank" rel="noopener"
                   class="text-blue-400 hover:text-blue-300 font-mono inline-flex items-center gap-1 break-all">
                    {{ parse_url(config('clientspace.cloudpanel_url'), PHP_URL_HOST) }}
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>
            <div>
                <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Username') }}</div>
                <div class="flex items-center gap-2">
                    <code class="text-white font-mono select-all">{{ $client->cp_username }}</code>
                    <button type="button"
                            @click="navigator.clipboard.writeText(@js($client->cp_username)); copied='user'; setTimeout(()=>copied='',1500)"
                            class="text-gray-500 hover:text-blue-400 text-xs transition" title="{{ __('Copy username') }}">
                        <i class="fa-solid" :class="copied==='user' ? 'fa-check text-green-400' : 'fa-copy'"></i>
                    </button>
                </div>
            </div>
            <div>
                <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Password') }}</div>
                @if($client->cp_password)
                    <div class="flex items-center gap-2">
                        <code class="text-white font-mono select-all" x-text="showPw ? @js($client->cp_password) : '••••••••••'"></code>
                        <button type="button" @click="showPw = !showPw" class="text-gray-500 hover:text-blue-400 text-xs transition" :title="showPw ? 'Hide' : 'Show'">
                            <i class="fa-solid" :class="showPw ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                        <button type="button"
                                @click="navigator.clipboard.writeText(@js($client->cp_password)); copied='pw'; setTimeout(()=>copied='',1500)"
                                class="text-gray-500 hover:text-blue-400 text-xs transition" title="{{ __('Copy password') }}">
                            <i class="fa-solid" :class="copied==='pw' ? 'fa-check text-green-400' : 'fa-copy'"></i>
                        </button>
                    </div>
                @else
                    <span class="text-gray-500 italic text-xs">{{ __('— not stored —') }}</span>
                @endif
            </div>
        </div>
    @else
        <div class="text-sm text-amber-400/80 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            {{ __('This client has no CloudPanel account linked. Edit the client and set a CP username to create one.') }}
        </div>
    @endif
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <div class="bg-gray-900 border border-gray-800 rounded-xl p-6">
        <h3 class="font-bold text-white mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
            {{ __('Personal Information') }}
        </h3>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Name:') }}</span><span class="text-white">{{ $client->first_name }} {{ $client->last_name }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Email:') }}</span><span class="text-white">{{ $client->email }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Company:') }}</span><span class="text-white">{{ $client->company ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Phone:') }}</span><span class="text-white">{{ $client->phone ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Registered:') }}</span><span class="text-white">{{ $client->created_at->format(\App\Models\Setting::dateFormat()) }}</span></div>
        </div>
    </div>
    <div class="bg-gray-900 border border-gray-800 rounded-xl p-6">
        <h3 class="font-bold text-white mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
            {{ __('Billing Address') }}
        </h3>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Address:') }}</span><span class="text-white">{{ $client->address ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('City:') }}</span><span class="text-white">{{ $client->city ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('State:') }}</span><span class="text-white">{{ $client->state ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('ZIP:') }}</span><span class="text-white">{{ $client->zip ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">{{ __('Country:') }}</span><span class="text-white">{{ $client->country ?? '—' }}</span></div>
        </div>
    </div>
</div>

<div class="flex items-center justify-between mb-4">
    <h3 class="text-lg font-bold text-white">{{ __('Subscriptions') }}</h3>
    <a href="{{ route('admin.subscriptions.create', ['user_id' => $client->id]) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition font-semibold flex items-center gap-2">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>{{ __('Add Subscription') }}</span>
    </a>
</div>
<div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
<table class="min-w-full text-sm">
    <thead><tr class="border-b border-gray-800 text-gray-400 text-xs uppercase">
        <th class="py-3 px-4 text-left">{{ __('Domain') }} / {{ __('Server') }}</th><th class="py-3 px-4 text-left">{{ __('Plan') }}</th><th class="py-3 px-4 text-left">{{ __('Status') }}</th><th class="py-3 px-4 text-left">{{ __('Due Date') }}</th><th data-orderable="false" class="py-3 px-4 text-right">{{ __('Actions') }}</th>
    </tr></thead>
    <tbody>
    @forelse($client->subscriptions as $sub)
    <tr class="border-b border-gray-800 hover:bg-gray-800/10 transition">
        <td class="py-3 px-4">
            <a href="https://{{ $sub->domain }}" target="_blank" class="font-medium text-blue-400 hover:text-blue-300 transition flex items-center gap-1">
                {{ $sub->domain }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
            <div class="text-[11px] text-gray-500">{{ $sub->server?->locked() ? $sub->server->name : ($sub->server->hostname_or_ip ?? '—') }}</div>
        </td>
        <td class="py-3 px-4">
            <a href="{{ route('admin.plans.show', $sub->plan_id) }}" class="text-gray-300 hover:text-blue-400 transition font-semibold">{{ $sub->plan->name ?? '—' }}</a>
        </td>
        <td class="py-3 px-4">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest {{ $sub->status == 'Active' ? 'bg-green-900/50 text-green-400' : 'bg-red-900/50 text-red-400' }}">{{ __($sub->status) }}</span>
        </td>
        <td class="py-3 px-4 text-gray-400 text-xs">{{ $sub->next_due_date?->format(\App\Models\Setting::dateFormat()) ?? '—' }}</td>
        <td class="py-3 px-4 text-right">
            @if($sub->server?->locked())
            <div class="flex justify-end">@include('partials.needs-pro')</div>
            @else
            <div class="grid grid-cols-2 gap-2 w-max ml-auto">
                <a href="{{ route('admin.subscriptions.show', $sub) }}" title="{{ __('View Host Details') }}" class="w-7 h-7 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                    <i class="fa-solid fa-eye text-[10px]"></i>
                </a>
                @if($sub->status == 'Active')
                    <form action="{{ route('admin.subscriptions.suspend', $sub) }}" method="POST" class="inline">@csrf
                        <button title="{{ __('Suspend Site') }}" class="w-7 h-7 flex items-center justify-center rounded-lg bg-orange-600/20 text-orange-400 hover:bg-orange-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-pause text-[10px]"></i>
                        </button>
                    </form>
                @else
                    <form action="{{ route('admin.subscriptions.unsuspend', $sub) }}" method="POST" class="inline">@csrf
                        <button title="{{ __('Activate Site') }}" class="w-7 h-7 flex items-center justify-center rounded-lg bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-play text-[10px]"></i>
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.subscriptions.edit', $sub) }}" title="{{ __('Edit Info') }}" class="w-7 h-7 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                    <i class="fa-solid fa-pencil text-[10px]"></i>
                </a>
                <form action="{{ route('admin.subscriptions.destroy', $sub) }}" method="POST" class="inline" onsubmit="return confirm(@js(__('Permanently delete :domain? This removes everything from CloudPanel.', ['domain' => $sub->domain])))">
                    @csrf
                    @method('DELETE')
                    <button title="{{ __('Delete Host') }}" class="w-7 h-7 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm">
                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                    </button>
                </form>
            </div>
            @endif
        </td>
    </tr>
    @empty
    <tr><td colspan="5" class="py-4 px-4 text-center text-gray-500">{{ __('No subscriptions found.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
