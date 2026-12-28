@extends('layouts.admin')
@section('header', __('Invoices'))
@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <p class="text-gray-400 text-sm">{{ __('Bills for your clients. Paid plans are invoiced monthly, once per client and plan.') }}</p>
    <div class="flex gap-3">
        <form method="POST" action="{{ route('admin.invoices.generate') }}">
            @csrf
            <button class="bg-gray-800 hover:bg-gray-700 text-white text-sm px-5 py-2.5 rounded-xl transition font-bold"><i class="fa-solid fa-rotate mr-1"></i> {{ __('Generate due invoices') }}</button>
        </form>
        <a href="{{ route('admin.invoices.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-5 py-2.5 rounded-xl transition font-bold shadow-lg shadow-blue-600/20">{{ __('+ New Invoice') }}</a>
    </div>
</div>

<div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
    <table id="invoicesTable" class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-gray-800">
                <th class="py-3 text-left">{{ __('Number') }}</th>
                <th class="py-3 text-left">{{ __('Client') }}</th>
                <th class="py-3 text-left">{{ __('Date') }}</th>
                <th class="py-3 text-left">{{ __('Due') }}</th>
                <th class="py-3 text-left">{{ __('Total') }}</th>
                <th class="py-3 text-left">{{ __('Status') }}</th>
                <th data-orderable="false" class="py-3 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $invoice)
                <tr class="border-b border-gray-800/60">
                    <td class="py-3 font-bold text-white"><a href="{{ route('admin.invoices.show', $invoice) }}" class="hover:text-blue-400">{{ $invoice->number }}</a></td>
                    <td class="py-3">{{ $invoice->client['company'] ?: $invoice->client['name'] }}</td>
                    <td class="py-3" data-order="{{ $invoice->issued_at->format('Ymd') }}">{{ $invoice->issued_at->format(\App\Models\Setting::dateFormat()) }}</td>
                    <td class="py-3 {{ $invoice->isOverdue() ? 'text-rose-400 font-bold' : '' }}" data-order="{{ $invoice->due_at->format('Ymd') }}">{{ $invoice->due_at->format(\App\Models\Setting::dateFormat()) }}</td>
                    <td class="py-3" data-order="{{ $invoice->total }}">{{ $invoice->money($invoice->total) }}</td>
                    <td class="py-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ ['paid' => 'bg-green-500/15 text-green-400', 'unpaid' => 'bg-amber-500/15 text-amber-400', 'cancelled' => 'bg-gray-700/50 text-gray-400'][$invoice->status] }}">{{ __(ucfirst($invoice->status)) }}</span>
                    </td>
                    <td class="py-3">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('admin.invoices.show', $invoice) }}" title="{{ __('View') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-800 text-gray-300 hover:bg-gray-700"><i class="fa-solid fa-eye text-xs"></i></a>
                            @if($invoice->status === 'unpaid')
                                <form method="POST" action="{{ route('admin.invoices.remind', $invoice) }}" onsubmit="return confirm(@js(__('Send reminder').' '.$invoice->number.'?'))">
                                    @csrf
                                    <button title="{{ __('Send reminder') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-amber-600/20 text-amber-400 hover:bg-amber-600 hover:text-white"><i class="fa-solid fa-bell text-xs"></i></button>
                                </form>
                            @endif
                            @foreach($invoice->status === 'unpaid' ? ['paid' => ['fa-check', 'Mark as paid'], 'cancelled' => ['fa-ban', 'Cancel invoice']] : ['unpaid' => ['fa-rotate-left', 'Reopen']] as $status => [$icon, $label])
                                <form method="POST" action="{{ route('admin.invoices.status', $invoice) }}" onsubmit="return confirm(@js(__($label).' '.$invoice->number.'?'))">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <button title="{{ __($label) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white"><i class="fa-solid {{ $icon }} text-xs"></i></button>
                                </form>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<script>
$(document).ready(function() {
    $('#invoicesTable').DataTable({
        pageLength: 50,
        lengthMenu: [50, 100, 500],
        order: [[0, 'desc']],
        language: { search: "_INPUT_", searchPlaceholder: @json(__('Search invoices...')), lengthMenu: @json(__('Show _MENU_')) }
    });
});
</script>
@endsection
