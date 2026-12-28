@extends('layouts.admin')
@section('header', __('Create New Client'))
@section('content')
@if($errors->any())
    <div class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
@endif
<form action="{{ route('admin.clients.store') }}" method="POST" class="max-w-2xl space-y-6">
    @csrf
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('First Name *') }}</label>
            <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Last Name *') }}</label>
            <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
        </div>
    </div>
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Email Address *') }}</label>
        <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
    </div>
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Password *') }} <span class="text-xs text-gray-500">{{ __('(portal login)') }}</span></label>
        <input type="password" autocomplete="new-password" name="password" value="{{ old('password') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required minlength="8">
    </div>

    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Server *') }}</label>
        <select name="server_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
            <option value="">{{ __('— Select Server —') }}</option>
            @foreach($servers as $server)
            <option value="{{ $server->id }}" {{ old('server_id', $servers->firstWhere('is_default', true)?->id) == $server->id ? 'selected' : '' }} @disabled($server->locked())>{{ $server->name }}{{ $server->locked() ? ' ('.__('Needs Pro').')' : '' }}</option>
            @endforeach
        </select>
    </div>

    <hr class="border-gray-700">
    <p class="text-xs text-blue-400 font-semibold uppercase tracking-wider">{{ __('☁️ CloudPanel Access') }}</p>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('CloudPanel Username *') }} <span class="text-xs text-gray-500">{{ __('(lowercase, no spaces)') }}</span></label>
            <input type="text" name="cp_username" id="cp_username" value="{{ old('cp_username') }}"
                class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono"
                required pattern="[a-z0-9_-]+" title="{{ __('Lowercase letters, numbers, hyphens and underscores only') }}">
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('CloudPanel Password') }} <span class="text-xs text-gray-500">{{ __('(leave blank to auto-generate)') }}</span></label>
            <input type="password" autocomplete="new-password" name="cp_password" id="cp_password" value="{{ old('cp_password') }}"
                class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm font-mono"
                placeholder="{{ __('Auto-generated if empty') }}">
        </div>
    </div>

    <hr class="border-gray-700">

    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Company (optional)') }}</label>
        <input type="text" name="company" value="{{ old('company') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
    </div>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Phone') }}</label>
            <input type="tel" name="phone" value="{{ old('phone') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Country') }}</label>
            <select name="country" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                @include('partials.country-options', ['selected' => old('country')])
            </select>
        </div>
    </div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Address') }}</label><input type="text" name="address" value="{{ old('address') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
    <div class="grid grid-cols-3 gap-4">
        <div><label class="block text-sm text-gray-400 mb-1">{{ __('City') }}</label><input type="text" name="city" value="{{ old('city') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
        <div><label class="block text-sm text-gray-400 mb-1">{{ __('State') }}</label><input type="text" name="state" value="{{ old('state') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
        <div><label class="block text-sm text-gray-400 mb-1">ZIP</label><input type="text" name="zip" value="{{ old('zip') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
    </div>
    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg transition font-semibold">{{ __('Create Client') }}</button>
</form>

<script>
// Auto-generate CloudPanel username from first + last name
function generateCpUsername() {
    const first = document.getElementById('first_name').value.toLowerCase().replace(/[^a-z0-9]/g, '');
    const last  = document.getElementById('last_name').value.toLowerCase().replace(/[^a-z0-9]/g, '');
    const slug  = (first + last).substring(0, 32);
    const field = document.getElementById('cp_username');
    if (slug && !field.dataset.edited) field.value = slug;
}
document.getElementById('first_name').addEventListener('input', generateCpUsername);
document.getElementById('last_name').addEventListener('input', generateCpUsername);
document.getElementById('cp_username').addEventListener('input', function() {
    this.dataset.edited = '1';
    this.value = this.value.toLowerCase().replace(/[^a-z0-9_-]/g, '');
});
</script>
@endsection
