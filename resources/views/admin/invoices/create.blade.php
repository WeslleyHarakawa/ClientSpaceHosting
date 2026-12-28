@extends('layouts.admin')
@section('header', __('New Invoice'))
@section('content')
@php($input = 'w-full bg-gray-950 border border-gray-700/50 text-white rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-600')
<form method="POST" action="{{ route('admin.invoices.store') }}" class="space-y-6 bg-gray-900/40 border border-gray-800 rounded-2xl p-8">
    @csrf
    @if($errors->any())
        <div class="p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <label class="block text-sm font-bold text-gray-400">{{ __('Client') }}
            <select name="user_id" id="client" required class="{{ $input }} mt-2">
                <option value="">{{ __('Choose a client') }}</option>
                @foreach($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('user_id') == $client->id)>{{ $client->name }}{{ $client->company ? ' — '.$client->company : '' }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-bold text-gray-400">{{ __('Due') }}
            <input type="date" name="due_at" required value="{{ old('due_at', now()->addDays(7)->format('Y-m-d')) }}" class="{{ $input }} mt-2">
        </label>
    </div>
    <div>
        <p id="hint" class="text-sm text-gray-500 mb-3">{{ __('Choose a client: the services they have are filled in, and you can change them.') }}</p>
        <div id="lines" class="space-y-3"></div>
        <div class="mt-3 flex flex-wrap items-center gap-4">
            <button type="button" id="add-line" class="mt-3 text-sm text-blue-400 hover:text-blue-300"><i class="fa-solid fa-plus mr-1"></i> {{ __('Add line') }}</button>
            @if($catalog->count())
                <select id="add-service" class="bg-gray-950 border border-gray-700/50 text-gray-300 rounded-xl px-4 py-2 text-sm">
                    <option value="">{{ __('Add a service…') }}</option>
                    @foreach($catalog->groupBy('category') as $category => $items)
                        <optgroup label="{{ $category ?: __('Services') }}">
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" data-description="{{ $item->name }}{{ $item->cycle === 'once' ? '' : ' ('.mb_strtolower($item->cycle_label).')' }}" data-amount="{{ $item->price }}">{{ $item->name }} — {{ \App\Models\Setting::money($item->price) }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            @else
                @if(\App\Support\License::opens('admin.services.create'))
                <a href="{{ route('admin.services.create') }}" class="text-sm text-gray-500 hover:text-blue-400">{{ __('Register your services to add them here.') }}</a>
                @endif
            @endif
        </div>
    </div>
    <template id="line">
        <div class="flex gap-3">
            <input type="hidden" data-f="plan_id">
            <input type="text" data-f="description" placeholder="{{ __('Description') }}" maxlength="255" class="{{ $input }} flex-1">
            <input type="number" step="0.01" data-f="amount" placeholder="{{ __('Amount') }}" class="{{ $input }} !w-40">
            <button type="button" data-remove title="{{ __('Remove') }}" class="px-3 text-gray-500 hover:text-rose-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
    </template>
    <div class="flex justify-end">
        <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-6 py-3 rounded-xl font-bold">{{ __('Create Invoice') }}</button>
    </div>
</form>
<script>
(function () {
    const services = @js($services), old = @js(array_values(old('lines', [])));
    const client = document.getElementById('client'), box = document.getElementById('lines');
    const none = @js(__('This client has no services: write the lines yourself.'));
    const hint = document.getElementById('hint'), text = hint.textContent;
    let count = 0;
    function add(data) {
        const row = document.getElementById('line').content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-f]').forEach(f => {
            f.name = 'lines[' + count + '][' + f.dataset.f + ']';
            const value = data ? data[f.dataset.f] : null;
            f.value = value === null || value === undefined ? '' : (f.dataset.f === 'amount' && value !== '' ? Number(value).toFixed(2) : value);
        });
        row.querySelector('[data-remove]').onclick = () => row.remove();
        box.append(row);
        count++;
    }
    function fill() {
        box.textContent = '';
        const list = services[client.value] || [];
        hint.textContent = client.value && !list.length ? none : text;
        list.forEach(add);
        if (!list.length) add();
    }
    client.addEventListener('change', fill);
    document.getElementById('add-line').onclick = () => add();
    const picker = document.getElementById('add-service');
    picker?.addEventListener('change', () => {
        const option = picker.selectedOptions[0];
        if (!option.value) return;
        // an untouched empty line is replaced
        [...box.children].forEach(row => { if (![...row.querySelectorAll('[data-f]')].some(f => f.value)) row.remove(); });
        add({ description: option.dataset.description, amount: option.dataset.amount });
        picker.value = '';
    });
    old.length ? old.forEach(add) : fill();
})();
</script>
@endsection
