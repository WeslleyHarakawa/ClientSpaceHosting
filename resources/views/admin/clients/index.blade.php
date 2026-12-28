@extends('layouts.admin')
@section('header', __('Clients'))
@section('content')
<div x-data="{ 
    selected: [],
    selectAll: false,
    toggleAll() {
        this.selectAll = !this.selectAll;
        this.selected = this.selectAll ? @json($clients->pluck('id')) : [];
    },
    updateSelectAll() {
        this.selectAll = this.selected.length === {{ $clients->count() }};
    }
}">
    <div class="flex justify-between items-center mb-6">
        <div>
            <p class="text-gray-400 text-sm">{{ __('Manage your client database and their hosting services.') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <!-- Bulk Action Button -->
            <div x-show="selected.length > 0" x-cloak class="flex items-center gap-2 bg-red-900/30 border border-red-800 px-3 py-1.5 rounded-xl transition-all duration-300">
                <span class="text-red-300 text-[10px] font-black uppercase tracking-widest px-2" x-text="selected.length + ' selected'"></span>
                <form action="{{ route('admin.clients.bulkDestroy') }}" method="POST" onsubmit="return confirm(@js(__('Delete selected clients and all their subscriptions?')))">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-[10px] px-3 py-1.5 rounded-lg transition font-black uppercase tracking-widest shadow-lg shadow-red-600/20">
                        <i class="fa-solid fa-trash-can mr-1.5"></i> DELETE
                    </button>
                </form>
            </div>
            <a href="{{ route('admin.clients.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold transition shadow-lg shadow-blue-600/20">
                <i class="fa-solid fa-user-plus mr-2"></i> {{ __('NEW CLIENT') }}
            </a>
        </div>
    </div>

    <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
        <table id="clientsTable" class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-gray-800">
                    <th class="py-3 text-left w-10 non-sortable">
                        <input type="checkbox" @click="toggleAll()" x-model="selectAll" class="rounded bg-gray-950 border-gray-800 text-blue-600 focus:ring-blue-500 w-4 h-4 shadow-inner">
                    </th>
                    <th class="py-3 text-left">{{ __('Name') }}</th>
                    
                    <th class="py-3 text-left">{{ __('Company') }}</th>
                    <th class="py-3 text-left">{{ __('Server') }}</th>
                    <th class="py-3 text-center">{{ __('Services') }}</th>
                    <th data-orderable="false" class="py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach($clients as $client)
            <tr class="border-b border-gray-800/50 hover:bg-gray-800/20 transition group">
                <td class="py-4">
                    @if($client->id !== 1)
                        <input type="checkbox" value="{{ $client->id }}" x-model="selected" @change="updateSelectAll()" class="rounded bg-gray-950 border-gray-800 text-blue-600 focus:ring-blue-500 w-4 h-4 shadow-inner">
                    @else
                        <div class="w-4 h-4 rounded bg-gray-800/50 border border-gray-700/50 flex items-center justify-center opacity-40" title="{{ __('Super Admin Protected') }}">
                            <i class="fa-solid fa-lock text-[8px] text-gray-500"></i>
                        </div>
                    @endif
                </td>
                <td class="py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-gray-800 to-gray-900 border border-gray-700/50 flex items-center justify-center text-[10px] font-black text-gray-400 shadow-sm">{{ strtoupper(substr($client->name, 0, 2)) }}</div>
                        <a href="{{ route('admin.clients.show', $client) }}" class="font-bold text-white hover:text-blue-400 transition">{{ $client->name }}</a>
                    </div>
                </td>
                
                <td class="py-4 text-gray-500 italic">{{ $client->company ?? '—' }}</td>
                <td class="py-4 text-gray-300">
                    @if($client->server)
                        <span class="bg-gray-800 border border-gray-700 px-2 py-1 rounded text-xs">{{ $client->server->name }}</span>
                    @else
                        <span class="text-gray-600 text-xs">—</span>
                    @endif
                </td>
                <td class="py-4 text-center">
                    <span class="bg-blue-600/10 text-blue-400 px-3 py-1 rounded-full text-[10px] font-black border border-blue-500/20 uppercase tracking-widest shadow-sm">
                        {{ $client->subscriptions_count }} {{ __('Active') }}
                    </span>
                </td>
                <td class="py-4">
                    <div class="flex items-center justify-end gap-2">
                        <!-- View -->
                        <a href="{{ route('admin.clients.show', $client) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-400 hover:bg-blue-600 hover:text-white transition shadow-sm" title="{{ __('View Profile') }}">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </a>
                        <!-- Edit -->
                        <a href="{{ route('admin.clients.edit', $client) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm" title="{{ __('Edit Client') }}">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </a>
                        <!-- Delete -->
                        @if($client->id !== 1)
                        <form action="{{ route('admin.clients.destroy', $client) }}" method="POST" onsubmit="return confirm(@js(__('Delete this client and all their subscriptions?')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm" title="{{ __('Delete Client') }}">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#clientsTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        responsive: true,
        columnDefs: [
            { targets: 'non-sortable', orderable: false }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: @json(__('Search clients...')),
            lengthMenu: @json(__('Show _MENU_')),
        }
    });
});
</script>
@endsection
