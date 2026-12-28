<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Dashboard') }}</h2>
    </x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('partials.provision-progress', ['building' => $mySubscriptions->where('status', 'Provisioning')])
        @if(session('success'))
            <div class="mb-4 p-4 text-green-700 bg-green-100 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 text-red-700 bg-red-100 rounded-lg text-sm">{{ session('error') }}</div>
        @endif
        @if($open->count())
            <a href="{{ route('client.invoices') }}" class="mb-4 p-4 rounded-lg text-sm flex justify-between gap-4 {{ $open->contains(fn ($i) => $i->isOverdue()) ? 'text-red-700 bg-red-100' : 'text-amber-800 bg-amber-100' }}">
                <span>{{ __('Invoices to pay: :count', ['count' => $open->count()]) }}</span><span class="font-bold">{{ __('Invoices') }} →</span>
            </a>
        @endif

        <!-- My Active Services -->
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 mb-6">
            <h3 class="text-lg font-bold mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 0 0-3 3m3-3h.008v.008H5.25v-.008Zm13.5 0h.008v.008h-.008v-.008Z"/></svg>
                {{ __('My Active Services') }}
            </h3>
            @if($mySubscriptions->count())
            <table class="min-w-full text-sm">
                <thead><tr class="border-b"><th class="py-2 text-left">{{ __('Domain') }}</th><th class="py-2 text-left">{{ __('Plan') }}</th><th class="py-2 text-left">{{ __('Status') }}</th><th class="py-2 text-left">{{ __('Next Due') }}</th><th class="py-2 text-right"></th></tr></thead>
                <tbody>
                @foreach($mySubscriptions as $sub)
                <tr class="border-b hover:bg-gray-50 transition">
                    <td class="py-3 font-medium text-blue-600">
                        <a href="https://{{ $sub->domain }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $sub->domain }}</a>
                    </td>
                    <td class="py-3">{{ $sub->plan->name }}</td>
                    <td class="py-3"><span data-status="{{ $sub->id }}" class="px-2 py-1 rounded-full text-xs font-bold {{ $sub->status == 'Active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ __($sub->status) }}</span></td>
                    <td class="py-3 text-gray-500">{{ $sub->next_due_date?->format(\App\Models\Setting::dateFormat()) ?? '—' }}</td>
                    <td class="py-3 text-right"><a href="{{ route('client.subscription.show', $sub) }}" class="text-blue-600 hover:text-blue-800 text-xs font-medium">{{ __('View Details →') }}</a></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @else
            <p class="text-gray-500">{{ __('You have no active services yet.') }}</p>
            @endif
        </div>

        <!-- Available Plans -->
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
            <h3 class="text-lg font-bold mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                {{ __('Order New Hosting') }}
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($plans as $plan)
                <div class="relative border rounded-xl p-5 hover:border-blue-500 transition {{ $plan->is_free ? 'border-green-400 bg-green-50' : 'border-gray-200' }}">
                    <h4 class="font-bold text-lg">{{ $plan->name }}</h4>
                    <p class="text-gray-500 text-sm mt-1">{{ $plan->description }}</p>
                    <p class="text-xs text-gray-500 mt-2">@include('partials.plan-usage', ['plan' => $plan])</p>
                    <p class="text-2xl font-black mt-3 text-blue-600">{{ \App\Models\Setting::money($plan->price_monthly, 2) }}<span class="text-sm text-gray-400 font-normal">{{ __('/mo') }}</span></p>
                    @if($plan->is_free)<span class="inline-block mt-2 px-2 py-0.5 bg-green-100 text-green-700 rounded text-xs font-bold">{{ __('FREE TRIAL') }}</span>@endif
                    <a href="{{ route('client.checkout', $plan) }}" class="mt-4 block text-center bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg text-sm font-medium transition">
                        {{ $plan->is_free ? __('Start Free Trial') : __('Order Now') }}
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </div></div>
</x-app-layout>
