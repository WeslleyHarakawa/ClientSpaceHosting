@extends('layouts.admin')
@section('header', __('General Settings'))
@section('content')
<div class="w-full">
    @if($errors->any())
        <div class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf
        <section class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                {{ __('Global Configuration') }}
            </h3>
            @php
                $input = 'w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 transition';
                $selectedCountry = $country ?: 'PT';
                // the four most used, the currency of the country and whatever is saved
                $currencies = collect(['EUR', 'USD', 'GBP', 'BRL', \App\Support\CountryList::defaults($selectedCountry)['currency'], $currency])->unique()->values();
                $suggest = collect(\App\Support\CountryList::all())->keys()->mapWithKeys(function ($code) {
                    $d = \App\Support\CountryList::defaults($code);

                    return [$code => $d + ['label' => $d['currency'].' ('.trim(\App\Models\Setting::currencySymbol($d['currency'])).')']];
                });
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Default Country') }}</label>
                    <select name="country" id="default_country" class="{{ $input }}">
                        @include('partials.country-options', ['selected' => $selectedCountry])
                    </select>
                    <p class="text-xs text-gray-500">{{ __('Choosing a country suggests the currency, date format and language. You can change them.') }}</p>
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Currency') }}</label>
                    <select name="currency" id="currency" class="{{ $input }}">
                        @foreach($currencies as $code)
                            <option value="{{ $code }}" @selected($currency === $code)>{{ $code }} ({{ trim(\App\Models\Setting::currencySymbol($code)) }})</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500">{{ __('Prices are not converted: only the currency they are shown in changes.') }}</p>
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Default language') }}</label>
                    <select name="default_language" id="default_language" class="{{ $input }}">
                        <option value="">{{ __('Automatic (country or browser of the visitor)') }}</option>
                        @foreach(config('clientspace.locales') as $code => $name)
                            <option value="{{ $code }}" @selected($default_language === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-bold text-gray-400">{{ __('Date Format') }}</label>
                    <select name="date_format" id="date_format" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 transition">
                        <option value="Y-m-d" {{ ($date_format ?? 'Y-m-d') == 'Y-m-d' ? 'selected' : '' }}>{{ __('2026-07-22 (Y-m-d)') }}</option>
                        <option value="d/m/Y" {{ ($date_format ?? '') == 'd/m/Y' ? 'selected' : '' }}>{{ __('22/07/2026 (d/m/Y)') }}</option>
                        <option value="m/d/Y" {{ ($date_format ?? '') == 'm/d/Y' ? 'selected' : '' }}>{{ __('07/22/2026 (m/d/Y)') }}</option>
                        <option value="d-m-Y" {{ ($date_format ?? '') == 'd-m-Y' ? 'selected' : '' }}>{{ __('22-07-2026 (d-m-Y)') }}</option>
                        <option value="d.m.Y" {{ ($date_format ?? '') == 'd.m.Y' ? 'selected' : '' }}>{{ __('22.07.2026 (d.m.Y)') }}</option>
                    </select>
                    <p class="text-xs text-gray-500">{{ __('This format will be used for date fields across the portal (e.g. Next Due Date).') }}</p>
                </div>
            </div>
        </section>

        <section class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-2 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-building"></i>
                </div>
                {{ __('Your Company') }}
            </h3>
            <p class="text-sm text-gray-500 mb-6">{{ __('Used in the documents you give your clients.') }}</p>

            <div class="flex flex-wrap items-center gap-6 mb-8">
                <div class="w-48 h-24 rounded-xl border border-gray-700/50 bg-white flex items-center justify-center overflow-hidden">
                    @if($company['logo'])
                        <img src="{{ asset($company['logo']) }}" alt="{{ __('Logo') }}" class="max-w-full max-h-full object-contain p-2">
                    @else
                        <span class="text-xs text-gray-400">{{ __('No logo yet') }}</span>
                    @endif
                </div>
                <div class="space-y-2">
                    <input type="file" name="company_logo" accept="image/png,image/jpeg,image/webp" class="block text-sm text-gray-400 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:text-sm file:font-semibold file:px-4 file:py-2">
                    <p class="text-xs text-gray-500">{{ __('PNG, JPG or WebP, up to 2 MB.') }}</p>
                    @if($company['logo'])
                        <label class="flex items-center gap-2 text-xs text-gray-400"><input type="checkbox" name="remove_company_logo" value="1" class="rounded bg-gray-950 border-gray-700"> {{ __('Remove logo') }}</label>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach([
                    'name' => ['Company name', 'text'], 'tax_id' => ['Tax number (VAT / NIF / CNPJ)', 'text'],
                    'address' => ['Address', 'text'], 'zip' => ['Postal code', 'text'],
                    'city' => ['City', 'text'], 'country' => ['Country', 'country'],
                    'email' => ['E-mail', 'email'], 'phone' => ['Phone', 'tel'],
                    'website' => ['Website', 'url'],
                ] as $field => [$label, $type])
                    <label class="block">
                        <span class="block text-sm font-bold text-gray-400 mb-2">{{ __($label) }}</span>
                        @if($type === 'country')
                            <select name="company_country" class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm">
                                @include('partials.country-options', ['selected' => old('company_country', $company['country'])])
                            </select>
                        @else
                            <input type="{{ $type }}" name="company_{{ $field }}" value="{{ old('company_'.$field, $company[$field]) }}" maxlength="255"
                               class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 transition">
                        @endif
                    </label>
                @endforeach
                @foreach(['terms_url' => ['Terms of Service (address)', $terms_url], 'privacy_url' => ['Privacy Policy (address)', $privacy_url]] as $field => [$label, $value])
                    <label class="block">
                        <span class="block text-sm font-bold text-gray-400 mb-2">{{ __($label) }}</span>
                        <input type="url" name="{{ $field }}" value="{{ old($field, $value) }}" maxlength="255" placeholder="https://"
                               class="w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 transition">
                    </label>
                @endforeach
                <p class="text-xs text-gray-500 md:col-span-2">{{ __('With these addresses set, clients must accept them to place an order.') }}</p>
            </div>
        </section>

        <section class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-400 flex items-center justify-center"><i class="fa-solid fa-file-invoice"></i></div>
                {{ __('Invoices') }}
            </h3>
            @php($input = 'w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-5 py-3 text-sm focus:ring-2 focus:ring-blue-600 transition')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <label class="block text-sm font-bold text-gray-400">{{ __('Document title') }}
                    <input type="text" name="invoice_title" maxlength="60" value="{{ old('invoice_title', $invoice['title']) }}" placeholder="{{ __('Invoice') }}" class="{{ $input }} mt-2">
                </label>
                <label class="block text-sm font-bold text-gray-400">{{ __('Tax rate (%), added to the prices') }}
                    <input type="number" step="0.01" min="0" max="100" name="invoice_tax_rate" value="{{ old('invoice_tax_rate', $invoice['tax_rate']) }}" class="{{ $input }} mt-2">
                </label>
                <label class="block text-sm font-bold text-gray-400 md:col-span-2">{{ __('Text at the bottom (payment details, IBAN…)') }}
                    <textarea name="invoice_notes" rows="4" maxlength="1000" class="{{ $input }} mt-2">{{ old('invoice_notes', $invoice['notes']) }}</textarea>
                </label>
                <label class="flex items-center gap-3 text-sm text-gray-300 md:col-span-2">
                    <input type="checkbox" name="invoice_auto" value="1" @checked($invoice['auto']) class="rounded bg-gray-950 border-gray-700">
                    {{ __('Generate the invoices of paid plans automatically, 7 days before the due date.') }}
                </label>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-4 rounded-2xl shadow-xl transition text-sm font-bold uppercase tracking-widest">
                {{ __('Save Changes') }}
            </button>
        </div>
    </form>
</div>
<script>
document.getElementById('default_country').addEventListener('change', function () {
    const d = @js($suggest)[this.value];
    if (!d) return;
    const currency = document.getElementById('currency');
    const list = [['EUR', 'EUR (€)'], ['USD', 'USD ($)'], ['GBP', 'GBP (£)'], ['BRL', 'BRL (R$)']];
    if (!list.some(c => c[0] === d.currency)) list.unshift([d.currency, d.label]);
    currency.replaceChildren(...list.map(([value, text]) => new Option(text, value)));
    currency.value = d.currency;
    document.getElementById('date_format').value = d.date_format;
    document.getElementById('default_language').value = d.language;
});
</script>
@endsection
