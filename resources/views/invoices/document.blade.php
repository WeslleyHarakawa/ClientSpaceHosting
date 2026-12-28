<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $invoice->number }}</title>
    <style>
        body { margin: 0; background: #e5e7eb; color: #111827; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .bar { max-width: 800px; margin: 16px auto; display: flex; justify-content: space-between; padding: 0 16px; }
        .bar a, .bar button { font: inherit; color: #1d4ed8; background: none; border: 0; cursor: pointer; text-decoration: none; }
        .bar button { background: #2563eb; color: #fff; padding: 8px 18px; border-radius: 8px; font-weight: 600; }
        .page { max-width: 800px; margin: 0 auto 32px; background: #fff; padding: 48px; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        .top, .parties { display: flex; justify-content: space-between; gap: 32px; flex-wrap: wrap; }
        .top img { max-width: 220px; max-height: 90px; }
        h1 { margin: 0; font-size: 26px; text-align: right; }
        .muted { color: #6b7280; }
        .parties { margin: 36px 0; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6b7280; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 0; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
        th:last-child, td:last-child { text-align: right; white-space: nowrap; padding-left: 16px; }
        .totals { margin: 16px 0 0 auto; width: 280px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .total { font-size: 18px; font-weight: 700; border-top: 2px solid #111827; margin-top: 6px; padding-top: 8px; }
        .stamp { display: inline-block; margin-top: 8px; padding: 2px 10px; border-radius: 999px; font-weight: 700; font-size: 12px; text-transform: uppercase; }
        .paid { background: #dcfce7; color: #166534; } .unpaid { background: #fef3c7; color: #92400e; } .cancelled { background: #f3f4f6; color: #6b7280; }
        .notes { margin-top: 36px; white-space: pre-line; }
        @media print { body { background: #fff; } .bar { display: none; } .page { box-shadow: none; margin: 0; padding: 0; max-width: none; } @page { margin: 18mm; } }
    </style>
</head>
<body>
@php($company = $invoice->company)
@php($client = $invoice->client)
@php($format = \App\Models\Setting::dateFormat())
<div class="bar">
    <a href="{{ $back }}">← {{ __('Back') }}</a>
    <span style="display:flex;gap:10px;align-items:center">
        {{-- only the client the invoice belongs to pays it --}}
        @foreach($invoice->user_id === auth()->id() ? \App\Support\Gateways::for($invoice) : [] as $gateway)
            <form method="POST" action="{{ $gateway['url'] }}">@csrf<button type="submit">{{ $gateway['label'] }}</button></form>
        @endforeach
        <button type="button" onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
    </span>
</div>
<div class="page">
    <div class="top">
        <div>
            @if(!empty($company['logo']) && is_file(public_path($company['logo'])))
                <img src="{{ asset($company['logo']) }}" alt="{{ $company['name'] }}">
            @else
                <strong style="font-size:20px">{{ $company['name'] ?: config('app.name') }}</strong>
            @endif
        </div>
        <div style="text-align:right">
            <h1>{{ \App\Models\Setting::get('invoice_title') ?: __('Invoice') }}</h1>
            <div><strong>{{ $invoice->number }}</strong></div>
            <div class="muted">{{ __('Date') }}: {{ $invoice->issued_at->format($format) }}</div>
            <div class="muted">{{ __('Due') }}: {{ $invoice->due_at->format($format) }}</div>
            <span class="stamp {{ $invoice->status }}">{{ __(ucfirst($invoice->status)) }}</span>
        </div>
    </div>

    <div class="parties">
        <div>
            <h2>{{ __('From') }}</h2>
            <strong>{{ $company['name'] }}</strong><br>
            @foreach(array_filter([$company['tax_id'], $company['address'], trim($company['zip'].' '.$company['city']), \App\Support\CountryList::name($company['country']), $company['email'], $company['phone'], $company['website']]) as $line)
                {{ $line }}<br>
            @endforeach
        </div>
        <div>
            <h2>{{ __('Bill to') }}</h2>
            <strong>{{ $client['company'] ?: $client['name'] }}</strong><br>
            @foreach(array_filter([$client['company'] ? $client['name'] : null, $client['address'], $client['address2'], trim($client['zip'].' '.$client['city']), trim($client['state'].' '.\App\Support\CountryList::name($client['country'])), $client['email'], $client['phone']]) as $line)
                {{ $line }}<br>
            @endforeach
        </div>
    </div>

    <table>
        <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Amount') }}</th></tr></thead>
        <tbody>
            @foreach($invoice->lines as $line)
                <tr><td>{{ $line['description'] }}</td><td>{{ $invoice->money($line['amount']) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>{{ __('Subtotal') }}</span><span>{{ $invoice->money($invoice->subtotal) }}</span></div>
        @if($invoice->tax_rate > 0)
            <div><span>{{ __('Tax') }} ({{ (float) $invoice->tax_rate }}%)</span><span>{{ $invoice->money($invoice->tax) }}</span></div>
        @endif
        <div class="total"><span>{{ __('Total') }}</span><span>{{ $invoice->money($invoice->total) }}</span></div>
    </div>

    @if($invoice->notes)
        <div class="notes muted">{{ $invoice->notes }}</div>
    @endif
</div>
</body>
</html>
