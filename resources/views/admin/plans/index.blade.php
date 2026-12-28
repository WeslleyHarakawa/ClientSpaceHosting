@extends('layouts.admin')
@section('header', __('Hosting Plans'))
@section('content')
<div class="flex justify-between items-center mb-6">
    <p class="text-gray-400 text-sm">{{ __('Define and manage your hosting packages.') }}</p>
    <a href="{{ route('admin.plans.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-5 py-2.5 rounded-xl transition font-bold shadow-lg shadow-blue-600/20">{{ __('+ Create Plan') }}</a>
</div>

<div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
    <table id="plansTable" class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-gray-800">
                <th class="py-3 text-left">{{ __('Name') }}</th>
                <th class="py-3 text-left">{{ __('Monthly') }}</th>
                <th class="py-3 text-left">{{ __('Yearly') }}</th>
                <th class="py-3 text-left">{{ __('Sites') }}</th>
                <th class="py-3 text-left">{{ __('Redirects') }}</th>
                <th class="py-3 text-left">{{ __('Disk') }}</th>
                <th class="py-3 text-left">{{ __('Template') }}</th>
                <th class="py-3 text-left text-center">{{ __('Free?') }}</th>
                <th data-orderable="false" class="py-3 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($plans as $plan)
            <tr class="border-b border-gray-800/50">
                <td class="py-4 font-bold text-white"><a href="{{ route('admin.plans.show', $plan) }}" class="hover:text-blue-400 transition">{{ $plan->name }}</a></td>
                <td class="py-4 text-gray-300 font-medium">{{ \App\Models\Setting::money($plan->price_monthly, 2) }}</td>
                <td class="py-4 text-gray-300 font-medium">{{ \App\Models\Setting::money($plan->price_yearly, 2) }}</td>
                <td class="py-4 text-gray-300">{{ $plan->max_sites ?? '∞' }}</td>
                <td class="py-4 text-gray-300">{{ $plan->max_redirects ?? '∞' }}</td>
                <td class="py-4 text-gray-300" data-order="{{ $plan->diskLimit() ? $plan->disk_gb : 99999999 }}">{{ $plan->diskLimit() ? $plan->disk_gb.' GB' : '∞' }}</td>
                <td class="py-4 text-blue-400 font-mono text-[11px] uppercase tracking-wider">{{ $plan->cp_vhost_template }}</td>
                <td class="py-4 text-center">
                    @if($plan->is_free)
                        <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                    @else
                        <i class="fa-solid fa-circle-xmark text-rose-500/30 text-lg"></i>
                    @endif
                </td>
                <td class="py-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('admin.plans.show', $plan) }}" title="{{ __('View Plan') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800/50 text-gray-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </a>
                        <a href="{{ route('admin.plans.edit', $plan) }}" title="{{ __('Edit Plan') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                            <i class="fa-solid fa-pencil text-xs"></i>
                        </a>
                        <button type="button" title="{{ __('Delete Plan') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition shadow-sm"
                            data-delete="{{ route('admin.plans.destroy', $plan) }}" data-id="{{ $plan->id }}" data-name="{{ $plan->name }}" data-count="{{ $plan->subscriptions_count }}" data-heir="{{ $plan->heir()?->id }}">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script>
$(document).ready(function() {
    $('#plansTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        responsive: true,
        language: {
            search: "_INPUT_",
            searchPlaceholder: @json(__('Search plans...')),
            lengthMenu: @json(__('Show _MENU_')),
        }
    });
});
</script>
<dialog id="deletePlan" class="w-full max-w-md rounded-2xl border border-gray-700 bg-gray-900 text-gray-200 p-6 backdrop:bg-black/70">
    <form method="POST" class="space-y-4">
        @csrf
        @method('DELETE')
        <h3 class="text-lg font-bold text-white">{{ __('Delete Plan') }}: <span data-name></span></h3>
        <div data-move class="space-y-3">
            <p class="text-sm text-gray-400">{{ __('This plan holds sites or redirects. None of them is deleted: they move to the plan below.') }} (<strong data-count></strong>)</p>
            <label class="block text-sm text-gray-400">{{ __('Move them to') }}
                <select name="move_to" class="mt-1 w-full bg-gray-950 border border-gray-700 text-white rounded-lg px-3 py-2.5 text-sm">
                    @foreach($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ \App\Models\Setting::money($p->price_monthly, 2) }})</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <button type="button" data-cancel class="px-4 py-2 rounded-lg text-sm text-gray-400 hover:text-white">{{ __('Cancel') }}</button>
            <button class="px-4 py-2 rounded-lg text-sm font-bold bg-rose-600 hover:bg-rose-700 text-white">{{ __('Delete Plan') }}</button>
        </div>
    </form>
</dialog>
<script>
document.addEventListener('click', function (e) {
    const dialog = document.getElementById('deletePlan');
    if (e.target.closest('[data-cancel]')) return dialog.close();
    const button = e.target.closest('[data-delete]');
    if (!button) return;
    const select = dialog.querySelector('select'), count = Number(button.dataset.count);
    dialog.querySelector('form').action = button.dataset.delete;
    dialog.querySelector('[data-name]').textContent = button.dataset.name;
    dialog.querySelector('[data-count]').textContent = count;
    dialog.querySelector('[data-move]').hidden = count === 0;
    for (const option of select.options) option.hidden = option.disabled = option.value === button.dataset.id;
    select.value = button.dataset.heir;
    dialog.showModal();
});
</script>
@endsection
