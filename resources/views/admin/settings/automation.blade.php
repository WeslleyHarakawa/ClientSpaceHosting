@extends('layouts.admin')
@section('header', __('Billing and e-mails'))
@section('content')
@php($input = 'w-24 bg-gray-950 border border-gray-700/50 text-white rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-blue-600')
@if($errors->any())
    <div class="mb-6 px-5 py-4 bg-red-900/30 border border-red-700/50 text-red-300 rounded-xl text-sm space-y-1">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
@endif
@unless($ready || config('clientspace.demo'))
    <div class="mb-6 px-5 py-4 bg-amber-950/40 border border-amber-800/50 text-amber-200 rounded-xl text-sm">
        {{ __('E-mail is not set up: clients get no invoices, reminders or password links.') }}
        <a href="{{ route('admin.settings.smtp') }}" class="font-bold underline">SMTP →</a>
    </div>
@endunless

<form method="POST" action="{{ route('admin.settings.automation.save') }}" class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 shadow-xl mb-8 space-y-6 max-w-4xl">
    @csrf
    @foreach([
        'invoice_auto' => 'Generate the invoices of paid plans automatically, 7 days before the due date.',
        'notify_clients' => 'E-mail clients: welcome, hosting ready, invoice, reminders, last notice, suspension, payment received.',
        'notify_admin' => 'E-mail administrators: new client, new order, payment, deletion request, errors and suspensions.',
        'suspend_auto' => 'Suspend the sites of an unpaid plan automatically, and bring them back when it is paid.',
    ] as $key => $label)
        <label class="flex items-start gap-3 text-sm text-gray-200">
            <input type="checkbox" name="{{ $key }}" value="1" @checked($on[$key]) class="mt-0.5 rounded bg-gray-950 border-gray-700"> {{ __($label) }}
        </label>
    @endforeach
    <div class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-gray-800">
        @foreach([
            'remind_before' => 'Reminder: days before the due date',
            'remind_first' => 'First overdue notice: days after the due date',
            'remind_second' => 'Second overdue notice: days after the due date',
            'suspend_days' => 'Suspension: days after the due date',
        ] as $key => $label)
            <label class="flex items-center justify-between gap-4 text-sm text-gray-400">{{ __($label) }}
                <input type="number" min="1" max="90" required name="{{ $key }}" value="{{ old($key, $days[$key]) }}" class="{{ $input }}">
            </label>
        @endforeach
    </div>
    <p class="text-xs text-gray-500">{{ __('A last notice goes out 2 days before the suspension. Nobody is suspended if that notice could not be sent, and nothing is deleted. Your own sites are never charged or suspended.') }}</p>
    <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-8 py-3 rounded-xl transition font-bold">{{ __('Save Changes') }}</button>
</form>

<h3 class="text-lg font-bold text-white mb-2">{{ __('How your e-mails look') }}</h3>
<p class="text-sm text-gray-400 mb-4">{{ __('The logo and company data come from Settings > General.') }} <a href="{{ route('admin.settings.general') }}" class="text-blue-400 hover:underline">{{ __('Change') }} →</a></p>
<iframe src="{{ route('admin.settings.automation.preview') }}" title="{{ __('How your e-mails look') }}" class="w-full max-w-4xl rounded-2xl border border-gray-800 bg-white mb-8" style="height:900px"></iframe>

<h3 class="text-lg font-bold text-white mb-4">{{ __('Last e-mails') }}</h3>
<div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 overflow-x-auto">
    @if($notices->isEmpty())
        <p class="text-sm text-gray-500">{{ __('No e-mails yet.') }}</p>
    @else
    <table class="min-w-full text-sm">
        <thead><tr class="border-b border-gray-800 text-gray-400">
            <th class="py-2 pr-4 text-left">{{ __('Date') }}</th><th class="py-2 pr-4 text-left">{{ __('To') }}</th><th class="py-2 pr-4 text-left">{{ __('Subject') }}</th><th class="py-2 text-left">{{ __('Status') }}</th>
        </tr></thead>
        <tbody>
        @foreach($notices as $notice)
            <tr class="border-b border-gray-800/50 text-gray-300">
                <td class="py-2 pr-4 whitespace-nowrap">{{ $notice->created_at->format(\App\Models\Setting::dateFormat().' H:i') }}</td>
                <td class="py-2 pr-4">{{ $notice->to }}</td>
                <td class="py-2 pr-4">{{ $notice->subject }}</td>
                <td class="py-2">
                    <span class="font-bold {{ ['sent' => 'text-green-400', 'failed' => 'text-red-400'][$notice->status] ?? 'text-amber-400' }}">{{ __(['sent' => 'Sent', 'failed' => 'Failed'][$notice->status] ?? 'Waiting') }}</span>
                    @if($notice->status === 'failed')
                        <form method="POST" action="{{ route('admin.settings.automation.resend', $notice) }}" class="inline">@csrf<button class="ml-2 text-blue-400 hover:underline">{{ __('Send again') }}</button></form>
                        <div class="text-xs text-gray-500">{{ $notice->error }}</div>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
