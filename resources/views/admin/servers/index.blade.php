@extends('layouts.admin')
@section('header', __('Servers'))
@section('content')
@if(session('sync_now'))
    @include('partials.auto-sync')
@endif
<div class="flex justify-between items-center mb-6">
    <p class="text-gray-400 text-sm">{{ __('Manage your CloudPanel server infrastructure.') }}</p>
    <a href="{{ route('admin.servers.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-5 py-2.5 rounded-xl transition font-bold shadow-lg shadow-blue-600/20">{{ __('+ Add Server') }}</a>
</div>

<div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
    <table id="serversTable" class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-gray-800">
                <th class="py-3 text-left">{{ __('Name') }}</th>
                <th class="py-3 text-left">{{ __('IP / Hostname') }}</th>
                <th class="py-3 text-left">{{ __('Status') }}</th>
                <th class="py-3 text-left">{{ __('Disk') }}</th>
                <th class="py-3 text-center">{{ __('Hostings') }}</th>
                <th class="py-3 text-center">{{ __('Clients') }}</th>
                <th data-orderable="false" class="py-3 text-right non-sortable">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($servers as $server)
            <tr class="border-b border-gray-800/50">
                <td class="py-4 font-bold text-white">
                    <div class="flex items-center gap-2">
                        {{ $server->name }}
                        @if($server->is_default)
                            <span class="px-2 py-0.5 rounded bg-yellow-950/50 text-yellow-400 border border-yellow-900 text-[10px] font-black uppercase tracking-wider">{{ __('Primary') }}</span>
                        @endif
                    </div>
                </td>
                <td class="py-4 font-mono text-[13px]">
                    @if($server->locked())
                    <span class="text-gray-500">—</span>
                    @else
                    <a href="{{ $server->panelUrl() }}/login" target="_blank" class="text-blue-400 hover:text-blue-300 hover:underline transition flex items-center gap-1.5 w-max">
                        <span>{{ $server->hostname_or_ip }}</span>
                        <i class="fa-solid fa-up-right-from-square text-[9px] opacity-70"></i>
                    </a>
                    @endif
                </td>
                <td class="py-4">
                    @if(! \App\Support\Host::available($server))
                        @include('partials.needs-pro')
                    @elseif($server->install_status === 'pending')
                        <span class="flex items-center gap-1.5 px-3 py-1 w-max rounded-full text-[10px] font-black uppercase tracking-widest bg-yellow-900/30 text-yellow-400 border border-yellow-800/50">
                            <i class="fa-solid fa-clock"></i> {{ __('Queued') }}
                        </span>
                    @elseif($server->install_status === 'installing')
                        <span class="flex items-center gap-1.5 px-3 py-1 w-max rounded-full text-[10px] font-black uppercase tracking-widest bg-blue-900/30 text-blue-400 border border-blue-800/50">
                            <i class="fa-solid fa-spinner fa-spin"></i> {{ __('Installing') }}
                        </span>
                    @elseif($server->install_status === 'failed')
                        <span class="flex items-center gap-1.5 px-3 py-1 w-max rounded-full text-[10px] font-black uppercase tracking-widest bg-rose-900/30 text-rose-400 border border-rose-800/50">
                            <i class="fa-solid fa-triangle-exclamation"></i> {{ __('Install Failed') }}
                        </span>
                    @else
                        <span class="flex items-center w-max gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest {{ $server->is_active ? 'bg-emerald-900/30 text-emerald-400 border border-emerald-800/50' : 'bg-rose-900/30 text-rose-400 border border-rose-800/50' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $server->is_active ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                            {{ $server->is_active ? 'Online' : 'Offline' }}
                        </span>
                    @endif
                </td>
                <td class="py-4 text-gray-300 text-xs" data-order="{{ $server->locked() ? -1 : ($server->diskPercent() ?? -1) }}" style="min-width:150px">
                    @if($server->locked() || $server->diskPercent() === null)
                        —
                    @else
                        @include('partials.disk-bar', ['label' => __('Disk'), 'used' => $server->disk_used, 'limit' => $server->disk_total])
                    @endif
                </td>
                <td class="py-4 text-center">
                    <a href="{{ route('admin.servers.show', $server) }}?tab=domains" class="hover:opacity-85 transition inline-block">
                        <span class="bg-blue-600/10 text-blue-400 px-3 py-1 rounded-full text-[10px] font-black border border-blue-500/20 uppercase tracking-widest shadow-sm cursor-pointer">
                            {{ $server->subscriptions_count }}
                        </span>
                    </a>
                </td>
                <td class="py-4 text-center">
                    <a href="{{ route('admin.servers.show', $server) }}?tab=clients" class="hover:opacity-85 transition inline-block">
                        <span class="bg-emerald-600/10 text-emerald-400 px-3 py-1 rounded-full text-[10px] font-black border border-emerald-500/20 uppercase tracking-widest shadow-sm cursor-pointer">
                            {{ $server->clients_count }}
                        </span>
                    </a>
                </td>
                <td class="py-4 text-right">
                    @if($server->locked())
                    <div class="grid grid-cols-2 gap-2 w-max ml-auto">
                    <a href="{{ route('admin.servers.show', ['server' => $server, 'remove' => 1]) }}" title="{{ __('Remove from this panel') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm"><i class="fa-solid fa-trash-can text-xs"></i></a>
                    <a href="{{ route('admin.servers.show', $server) }}" title="{{ __('Unlock with Pro') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-yellow-900/30 text-yellow-400"><i class="fa-solid fa-lock text-xs"></i></a>
                    </div>
                    @else
                    <div class="grid grid-cols-2 gap-2 w-max ml-auto">
                        <!-- View Server Details -->
                        <a href="{{ route('admin.servers.show', $server) }}" title="{{ __('View Server') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </a>

                        <!-- Default/Primary Toggle -->
                        @if($server->is_default)
                            <button disabled title="{{ __('Primary Server') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-yellow-600/20 text-yellow-400 cursor-default shadow-sm">
                                <i class="fa-solid fa-star text-xs"></i>
                            </button>
                        @else
                            <form @unless(\App\Support\Host::available($server)) style="display:none" @endunless action="{{ route('admin.servers.makeDefault', $server) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" title="{{ __('Make Default/Primary') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-500 hover:bg-yellow-600/20 hover:text-yellow-400 transition shadow-sm">
                                    <i class="fa-regular fa-star text-xs"></i>
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('admin.servers.edit', $server) }}" title="{{ __('Edit Server') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </a>
                        <form action="{{ route('admin.servers.destroy', $server) }}" method="POST" class="inline" onsubmit="return confirm(@js(__('Delete this server?')))">
                            @csrf
                            @method('DELETE')
                            <button title="{{ __('Delete Server') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                    </div>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script>
$(document).ready(function() {
    $('#serversTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        responsive: true,
        columnDefs: [
            { targets: 'non-sortable', orderable: false }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: @json(__('Search servers...')),
            lengthMenu: @json(__('Show _MENU_')),
        }
    });
});
</script>
@endsection
