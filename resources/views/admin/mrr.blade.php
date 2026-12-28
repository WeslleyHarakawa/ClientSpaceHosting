@extends('layouts.admin')
@section('header', __('Monthly recurring revenue'))
@section('content')
<p class="text-gray-400 mb-6">{{ __('What makes up the MRR: each client pays a plan once, however many sites it holds.') }}</p>
@if($rows->count())
<div class="overflow-x-auto">
<table class="min-w-full text-sm">
    <thead><tr class="border-b border-gray-800 text-left text-gray-400"><th class="py-2">{{ __('Client') }}</th><th class="py-2">{{ __('Plan') }}</th><th class="py-2">{{ __('Domain') }}</th><th class="py-2 text-right">{{ __('Price Monthly') }}</th></tr></thead>
    <tbody>
    @foreach($rows as $row)
        <tr class="border-b border-gray-800/50 align-top">
            <td class="py-3"><a href="{{ route('admin.clients.show', $row->first()->user_id) }}" class="text-blue-400 hover:underline font-semibold">{{ $row->first()->user->name ?? 'N/A' }}</a></td>
            <td class="py-3"><a href="{{ route('admin.plans.show', $row->first()->plan_id) }}" class="text-gray-200 hover:underline">{{ $row->first()->plan->name }}</a></td>
            <td class="py-3">@foreach($row as $sub)<div><a href="{{ route('admin.subscriptions.show', $sub) }}" class="text-gray-300 hover:text-blue-400">{{ $sub->domain }}</a></div>@endforeach</td>
            <td class="py-3 text-right font-semibold text-white">{{ \App\Models\Setting::money($row->first()->plan->price_monthly) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot><tr><td colspan="3" class="py-3 font-bold text-white">{{ __('Total') }}</td><td class="py-3 text-right text-lg font-black text-green-400">{{ \App\Models\Setting::money($mrr) }}</td></tr></tfoot>
</table>
</div>
@else
<p class="text-gray-500">{{ __('No paying clients yet.') }}</p>
@endif
@endsection
