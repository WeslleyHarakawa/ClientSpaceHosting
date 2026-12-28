@extends('layouts.admin')
@section('header', __('Subscriptions / Hosted Domains'))
@section('content')
@php $overDisk = collect(\App\Support\Disk::over(\App\Support\Disk::WARN))->mapWithKeys(fn ($r) => [$r['user_id'].':'.$r['plan_id'] => $r['percent']])->all(); @endphp
@if($status)
<p class="mb-4 text-sm text-gray-400">{{ __('Showing only:') }} <strong class="text-white">{{ __($status) }}</strong> · <a href="{{ route('admin.subscriptions.index') }}" class="text-blue-400 hover:underline">{{ __('Show all') }}</a></p>
@endif
@include('partials.provision-progress', ['building' => $subscriptions->where('status', 'Provisioning')])
<div x-data="{ 
    selected: [],
    selectAll: false,
    toggleAll() {
        this.selectAll = !this.selectAll;
        this.selected = this.selectAll ? @json($subscriptions->pluck('id')) : [];
    },
    updateSelectAll() {
        this.selectAll = this.selected.length === {{ $subscriptions->count() }};
    }
}">
    <div class="flex justify-between items-center mb-6" style="flex-wrap:wrap;gap:12px">
        <div>
            <p class="text-gray-400 text-sm">{{ __('Manage all hosted domains. Suspend or activate any account.') }}</p>
        </div>
        <div class="flex items-center gap-3" style="flex-wrap:wrap">
            <!-- Bulk Action Button -->
            <div x-show="selected.length > 0" x-cloak class="flex items-center gap-2 bg-red-900/30 border border-red-800 px-3 py-1.5 rounded-xl transition-all duration-300">
                <span class="text-red-300 text-[10px] font-black uppercase tracking-widest px-2" x-text="selected.length + ' selected'"></span>
                <form action="{{ route('admin.subscriptions.bulkDestroy') }}" method="POST" onsubmit="return confirm(@js(__('Permanently delete the selected hostings from CloudPanel and from this panel?')))">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-[10px] px-3 py-1.5 rounded-lg transition font-black uppercase tracking-widest shadow-lg shadow-red-600/20">
                        <i class="fa-solid fa-trash-can mr-1.5"></i> DELETE
                    </button>
                </form>
            </div>
            <a href="{{ route('admin.subscriptions.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition font-semibold flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>{{ __('Add Subscription') }}</span>
            </a>
            <a href="{{ route('admin.subscriptions.sync') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition font-semibold flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-rotate text-xs"></i>
                <span>{{ __('Import orphan hosts') }}</span>
            </a>
        </div>
    </div>

    <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl mt-4">
        <table id="subscriptionsTable" class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-gray-800">
                    <th class="py-2 text-left w-10 non-sortable">
                        <input type="checkbox" @click="toggleAll()" x-model="selectAll" class="rounded bg-gray-950 border-gray-800 text-blue-600 focus:ring-blue-500 w-4 h-4 shadow-inner">
                    </th>
                    <th class="py-2 text-left text-gray-400">{{ __('Client') }}</th>
                    <th class="py-2 text-left text-gray-400">{{ __('Domain') }} / {{ __('Server') }}</th>
                    <th class="py-2 text-left text-gray-400">{{ __('Plan') }}</th>
                    <th class="py-2 text-left text-gray-400">{{ __('Status') }}</th>
                    <th class="py-2 text-left text-gray-400">{{ __('Due Date') }}</th>
                    <th class="py-2 text-left text-gray-400">{{ __('Disk') }}</th>
                    <th data-orderable="false" class="py-2 text-right text-gray-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($subscriptions as $sub)
            @php($locked = $lockedServers->contains($sub->server_id))
            <tr class="border-b border-gray-800/50 hover:bg-gray-800/20 transition group {{ $sub->delete_requested ? 'bg-red-900/20' : '' }}">
                <td class="py-3">
                    <input type="checkbox" @if($locked) disabled style="visibility:hidden" @endif value="{{ $sub->id }}" x-model="selected" @change="updateSelectAll()" class="rounded bg-gray-950 border-gray-800 text-blue-600 focus:ring-blue-500 w-4 h-4 shadow-inner">
                </td>
                <td class="py-3">
                    @if($sub->user)
                        <a href="{{ route('admin.clients.show', $sub->user) }}" class="hover:text-blue-400 hover:underline transition font-semibold text-gray-200">{{ $sub->user->name }}</a>
                    @else
                        <span class="text-gray-500 italic text-xs uppercase tracking-tighter">{{ __('N/A') }}</span>
                    @endif
                </td>
                <td class="py-3 text-blue-400 font-medium">
                    <a href="https://{{ $sub->domain }}" target="_blank" class="hover:underline">{{ $sub->domain }}</a>
                    <div class="text-[11px] font-normal text-gray-500">{{ $locked ? $sub->server->name : ($sub->server->hostname_or_ip ?? 'N/A') }}</div>
                    @if($sub->redirect_url)
                        <div class="text-[11px] font-normal text-gray-400">→ {{ $sub->redirect_url }}</div>
                    @endif
                    @if($sub->delete_requested)
                        <div class="text-[10px] font-bold text-red-500 uppercase tracking-tighter">{{ __('DELETION REQUESTED') }}</div>
                    @endif
                </td>
                <td class="py-3 items-center">
                    <a href="{{ route('admin.plans.show', $sub->plan_id) }}" class="hover:text-blue-400 hover:underline transition font-semibold text-gray-200">{{ $sub->plan->name ?? 'N/A' }}</a>
                </td>
                <td class="py-3">
                    <span data-status="{{ $sub->id }}" class="px-2 py-1 rounded-full text-xs font-bold {{ $sub->status == 'Active' ? 'bg-green-900 text-green-300' : ($sub->status == 'Suspended' ? 'bg-red-900 text-red-300' : 'bg-yellow-900 text-yellow-300') }}">
                        {{ __($sub->status) }}
                    </span>
                </td>
                <td class="py-3 text-gray-400">{{ $sub->next_due_date?->format(\App\Models\Setting::dateFormat()) ?? '—' }}</td>
                <td class="py-3 whitespace-nowrap {{ isset($overDisk[$sub->user_id.':'.$sub->plan_id]) ? 'text-red-400 font-bold' : 'text-gray-400' }}" data-order="{{ $locked ? -1 : ($sub->disk() ?? -1) }}">{{ $locked ? '—' : \App\Support\Disk::human($sub->disk()) }}@isset($overDisk[$sub->user_id.':'.$sub->plan_id])<div class="text-[11px] font-normal">{{ __('Client at :percent% of the plan', ['percent' => $overDisk[$sub->user_id.':'.$sub->plan_id]]) }}</div>@endisset</td>
                <td class="py-3 text-right">
                    @if($locked)
                    <div class="flex justify-end">@include('partials.needs-pro')</div>
                    @else
                    <div class="grid grid-cols-2 gap-2 w-max ml-auto">
                        <a href="{{ route('admin.subscriptions.show', $sub) }}" title="{{ __('View Host Details') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </a>
                        @if($sub->status == 'Active')
                            <form action="{{ route('admin.subscriptions.suspend', $sub) }}" method="POST" class="inline">@csrf
                                <button title="{{ __('Suspend Site') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-orange-600/20 text-orange-400 hover:bg-orange-600 hover:text-white transition shadow-sm">
                                    <i class="fa-solid fa-pause text-xs"></i>
                                </button>
                            </form>
                        @else
                            <form action="{{ route('admin.subscriptions.unsuspend', $sub) }}" method="POST" class="inline">@csrf
                                <button title="{{ __('Activate Site') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white transition shadow-sm">
                                    <i class="fa-solid fa-play text-xs"></i>
                                </button>
                            </form>
                        @endif
                        
                        <a href="{{ route('admin.subscriptions.edit', $sub) }}" title="{{ __('Edit Info') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </a>

                        <form action="{{ route('admin.subscriptions.destroy', $sub) }}" method="POST" class="inline" onsubmit="return confirm(@js(__('Permanently delete :domain? This removes everything from CloudPanel.', ['domain' => $sub->domain])))">
                            @csrf
                            @method('DELETE')
                            <button title="{{ __('Delete (CloudPanel & DB)') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm {{ $sub->delete_requested ? 'ring-2 ring-red-500 ring-offset-2 ring-offset-gray-950' : '' }}">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                    </div>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="py-6 text-center text-gray-500">{{ __('No subscriptions found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#subscriptionsTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        responsive: true,
        order: [[5, 'desc']], // Sort by due date desc
        columnDefs: [
            { targets: 'non-sortable', orderable: false }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: @json(__('Search domains, clients, servers...')),
            lengthMenu: @json(__('Show _MENU_')),
        }
    });
});
</script>
@endsection
