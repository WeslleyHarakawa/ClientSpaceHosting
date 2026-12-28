@extends('layouts.admin')
@section('header', __('Auto-Discovery Scanner'))
@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <p class="text-gray-400 text-sm">{{ __('We scanned your active servers and found these sites that are NOT yet managed by the portal.') }}</p>
        <p class="text-[10px] text-blue-500 font-black uppercase tracking-widest mt-1">{{ __('Found') }} {{ count($discovered) }} {{ __('unmanaged hosts') }}</p>
    </div>
    <div class="flex gap-3">
        <a href="{{ route('admin.subscriptions.auto-discovery') }}" class="bg-gray-800 hover:bg-gray-700 text-white text-xs px-4 py-2 rounded-lg transition border border-gray-700 font-bold">
            <i class="fa-solid fa-arrows-rotate mr-2"></i> {{ __('RESCAN SERVERS') }}
        </a>
        <a href="{{ route('admin.subscriptions.index') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-4 py-2 rounded-lg transition font-bold shadow-lg shadow-blue-600/20">
            {{ __('BACK TO LIST') }}
        </a>
    </div>
</div>

<div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
    <table id="discoveryTable" class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-gray-800">
                <th class="py-3 text-left">{{ __('Domain') }}</th>
                <th class="py-3 text-left">{{ __('CP User') }}</th>
                <th class="py-3 text-left">{{ __('Server') }}</th>
                <th class="py-3 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($discovered as $site)
            <tr class="border-b border-gray-800/50 hover:bg-blue-900/5 transition">
                <td class="py-4 font-bold text-blue-400">
                    <a href="https://{{ $site['domain'] }}" target="_blank" class="hover:underline flex items-center gap-2">
                        {{ $site['domain'] }}
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-50"></i>
                    </a>
                </td>
                <td class="py-4 text-gray-400 font-mono text-xs">{{ $site['cp_user'] }}</td>
                <td class="py-4">
                    <div class="flex flex-col">
                        <span class="text-white font-bold">{{ $site['server_name'] }}</span>
                        <span class="text-[10px] text-gray-500 font-mono">{{ $site['server_ip'] }}</span>
                    </div>
                </td>
                <td class="py-4 text-right">
                    <a href="{{ route('admin.subscriptions.assign', ['domain' => $site['domain'], 'cp_user' => $site['cp_user'], 'server_id' => $site['server_id']]) }}" 
                       class="inline-flex items-center gap-2 bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white px-4 py-2 rounded-xl text-xs font-black transition border border-emerald-900/50 uppercase tracking-tighter">
                        <i class="fa-solid fa-link"></i>
                        {{ __('QUICK ASSIGN') }}
                    </a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script>
$(document).ready(function() {
    $('#discoveryTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        responsive: true,
        order: [[0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: @json(__('Filter discovered sites...')),
            lengthMenu: @json(__('Show _MENU_')),
        }
    });
});
</script>
@endsection
