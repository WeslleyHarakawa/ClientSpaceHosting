{{-- Where this plan's hostings are created; the primary server is suggested. --}}
@php
    $servers = \App\Models\Server::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
    $chosen = old('server_id', ($plan->server_id ?? null) ?: $servers->firstWhere('is_default', true)?->id);
@endphp
<div>
    <label class="block text-sm text-gray-400 mb-1" for="plan_server">{{ __('Server for new hostings') }}</label>
    <select name="server_id" id="plan_server" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        @foreach($servers as $s)
            <option value="{{ $s->id }}" @selected($chosen == $s->id) @disabled($s->locked())>{{ $s->name }} ({{ $s->locked() ? __('Needs Pro') : $s->hostname_or_ip }}){{ $s->is_default ? ' — '.__('Primary server') : '' }}</option>
        @endforeach
    </select>
</div>
