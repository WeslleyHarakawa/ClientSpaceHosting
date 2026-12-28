@extends('layouts.admin')
@section('header', __('Edit Subscription') . ': ' . $subscription->domain)
@section('content')
<div class="mb-8">
    <a href="{{ route('admin.subscriptions.index') }}" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-2 text-sm font-bold uppercase tracking-wider">
        <i class="fa-solid fa-arrow-left"></i> {{ __('Back to Subscriptions') }}
    </a>
</div>

<div class="max-w-3xl">
    <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
        <form action="{{ route('admin.subscriptions.update', $subscription) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Domain -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Domain Name') }}</label>
                    <input type="text" name="domain" value="{{ old('domain', $subscription->domain) }}"
                           class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" required>
                </div>

                @if($subscription->site_type === 'redirect')
                <div class="md:col-span-2">
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Redirect to') }}</label>
                    <input type="url" name="redirect_url" value="{{ old('redirect_url', $subscription->redirect_url) }}" required
                           class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none">
                </div>
                @endif

                <!-- Client -->
                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Assigned Client') }}</label>
                    <select name="user_id" id="user_id" class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 outline-none transition" required>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ $subscription->user_id == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Plan -->
                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Hosting Plan') }}</label>
                    <select name="plan_id" id="plan_id" class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 outline-none transition" required>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ $subscription->plan_id == $plan->id ? 'selected' : '' }}>{{ $plan->name }} - {{ \App\Models\Setting::money($plan->price_monthly) }}/mo</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Status') }}</label>
                    <select name="status" class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 outline-none transition" required>
                        <option value="Active" {{ $subscription->status == 'Active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="Suspended" {{ $subscription->status == 'Suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                        @foreach(array_diff(array_unique(['Pending', $subscription->status]), ['Active', 'Suspended']) as $other)
                        <option value="{{ $other }}" {{ $subscription->status == $other ? 'selected' : '' }}>{{ __($other) }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Next Due Date -->
                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">{{ __('Next Due Date') }}</label>
                    <input type="text" name="next_due_date" id="next_due_date" value="{{ old('next_due_date', $subscription->next_due_date ? $subscription->next_due_date->format(\App\Models\Setting::dateFormat()) : '') }}"
                           class="w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-white focus:border-blue-500 outline-none transition" required>
                </div>
            </div>

            <div class="pt-6 border-t border-gray-800 flex justify-between items-center">
                <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold leading-relaxed">
                    <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i>
                    {{ __('Changing the assigned client re-links the site in CloudPanel (only if the client has a CP account).') }}<br>
                    {{ __('Renaming the domain does') }} <em>not</em> {{ __('rename the CloudPanel site — use Delete + Create for that.') }}
                </p>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black uppercase tracking-widest text-xs px-8 py-3 rounded-xl transition shadow-lg shadow-blue-600/20">
                    {{ __('Update Subscription') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Technical Info (Read Only in Edit) -->
    <div class="mt-8 bg-blue-900/5 border border-blue-900/20 rounded-2xl p-6">
        <h4 class="text-blue-400 text-xs font-black uppercase tracking-widest mb-4">{{ __('Technical Reference') }}</h4>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-sm">
            <div>
                <span class="block text-[10px] font-black text-gray-600 uppercase tracking-tighter mb-1">{{ __('CP User') }}</span>
                <span class="text-gray-300 font-mono">{{ $subscription->cp_user }}</span>
            </div>
            <div>
                <span class="block text-[10px] font-black text-gray-600 uppercase tracking-tighter mb-1">{{ __('Server') }}</span>
                <span class="text-gray-300 font-mono">{{ $subscription->server->hostname_or_ip ?? 'N/A' }}</span>
            </div>
            <div>
                <span class="block text-[10px] font-black text-gray-600 uppercase tracking-tighter mb-1">{{ __('Platform') }}</span>
                <span class="text-gray-300">{{ $subscription->platform() ?? '—' }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#next_due_date", { theme: "dark", dateFormat: @json(\App\Models\Setting::dateFormat()), disableMobile: "true" });

    // Searchable client dropdown with Ajax merge for results beyond the first 20.
    const userEl = document.getElementById('user_id');
    if (userEl) {
        const userSelect = new Choices(userEl, {
            allowHTML: false,
            searchEnabled: true,
            searchPlaceholderValue: @json(__('Type to search by name, email or CP user…')),
            searchResultLimit: 20,
            itemSelectText: '',
            shouldSort: false,
            classNames: { containerInner: ['choices__inner', 'bg-gray-950', 'border-gray-800', 'rounded-xl'] }
        });
        let timer, abortCtrl;
        const SEARCH_URL = @json(route('admin.clients.search'));
        userEl.addEventListener('search', (event) => {
            const q = (event.detail.value || '').trim();
            clearTimeout(timer);
            if (abortCtrl) abortCtrl.abort();
            if (q.length < 1) return;
            timer = setTimeout(async () => {
                abortCtrl = new AbortController();
                try {
                    const res = await fetch(`${SEARCH_URL}?q=${encodeURIComponent(q)}`, {
                        signal: abortCtrl.signal,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!res.ok) return;
                    const users = await res.json();
                    const existing = new Set(Array.from(userEl.options).map(o => String(o.value)));
                    const fresh = users
                        .filter(u => !existing.has(String(u.id)))
                        .map(u => ({ value: String(u.id), label: `${u.name} (${u.email})` }));
                    if (fresh.length) userSelect.setChoices(fresh, 'value', 'label', false);
                } catch (e) {
                    if (e.name !== 'AbortError') console.warn('client search', e);
                }
            }, 250);
        });
    }

    if (document.getElementById('plan_id')) {
        new Choices('#plan_id', {
            allowHTML: false,
            searchEnabled: true,
            searchPlaceholderValue: @json(__('Type to search plans…')),
            itemSelectText: '',
            shouldSort: false,
            classNames: { containerInner: ['choices__inner', 'bg-gray-950', 'border-gray-800', 'rounded-xl'] }
        });
    }
});
</script>
@endpush
