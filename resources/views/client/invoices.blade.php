<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Invoices') }}</h2>
    </x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @foreach(['success' => 'bg-green-100 text-green-800', 'error' => 'bg-red-100 text-red-800'] as $key => $colors)
            @if(session($key))<div class="mb-4 p-4 rounded-lg {{ $colors }}">{{ session($key) }}</div>@endif
        @endforeach
        <div class="bg-white overflow-x-auto shadow-sm sm:rounded-lg p-6">
            @if($invoices->count())
            <table class="min-w-full text-sm">
                <thead><tr class="border-b"><th class="py-2 text-left">{{ __('Number') }}</th><th class="py-2 text-left">{{ __('Date') }}</th><th class="py-2 text-left">{{ __('Due') }}</th><th class="py-2 text-left">{{ __('Total') }}</th><th class="py-2 text-left">{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($invoices as $invoice)
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 font-medium">{{ $invoice->number }}</td>
                    <td class="py-3">{{ $invoice->issued_at->format(\App\Models\Setting::dateFormat()) }}</td>
                    <td class="py-3 {{ $invoice->isOverdue() ? 'text-red-600 font-bold' : '' }}">{{ $invoice->due_at->format(\App\Models\Setting::dateFormat()) }}</td>
                    <td class="py-3">{{ $invoice->money($invoice->total) }}</td>
                    <td class="py-3"><span class="px-2 py-1 rounded-full text-xs font-bold {{ ['paid' => 'bg-green-100 text-green-700', 'unpaid' => 'bg-yellow-100 text-yellow-800', 'cancelled' => 'bg-gray-100 text-gray-500'][$invoice->status] }}">{{ __(ucfirst($invoice->status)) }}</span></td>
                    <td class="py-3 text-right whitespace-nowrap">
                        @foreach(\App\Support\Gateways::for($invoice) as $gateway)
                            <form method="POST" action="{{ $gateway['url'] }}" class="inline">@csrf<button class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg mr-3">{{ $gateway['label'] }}</button></form>
                        @endforeach
                        <a href="{{ route('client.invoices.show', $invoice) }}" class="text-blue-600 hover:text-blue-800 text-xs font-medium">{{ __('View Details →') }}</a></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @else
            <p class="text-gray-500">{{ __('You have no invoices yet.') }}</p>
            @endif
        </div>
    </div></div>
</x-app-layout>
