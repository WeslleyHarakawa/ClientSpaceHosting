@extends('layouts.admin')
@section('header', __('Edit Client') . ': ' . $client->name)
@section('content')
<div class="mb-6">
    <a href="{{ route('admin.clients.index') }}" class="text-blue-400 hover:text-blue-300 text-sm">{{ __('← Back to Clients') }}</a>
</div>
@if($errors->any())
    <div class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
@endif
<form action="{{ route('admin.clients.update', $client) }}" method="POST" class="max-w-2xl space-y-6">
    @csrf
    @method('PUT')
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('First Name *') }}</label>
            <input type="text" name="first_name" value="{{ old('first_name', $client->first_name) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Last Name *') }}</label>
            <input type="text" name="last_name" value="{{ old('last_name', $client->last_name) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
        </div>
    </div>
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Email Address *') }}</label>
        <input type="email" name="email" value="{{ old('email', $client->email) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
    </div>
    <div class="p-4 bg-gray-800/50 border border-gray-700 rounded-lg">
        <label class="block text-sm text-gray-400 mb-1">{{ __('New Password (leave blank to keep current)') }}</label>
        <input type="password" name="password" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" minlength="8">
    </div>
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Company (optional)') }}</label>
        <input type="text" name="company" value="{{ old('company', $client->company) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
    </div>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Phone') }}</label>
            <input type="tel" name="phone" value="{{ old('phone', $client->phone) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Country') }}</label>
            <select name="country" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
                @include('partials.country-options', ['selected' => old('country', $client->country)])
            </select>
        </div>
    </div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Address') }}</label><input type="text" name="address" value="{{ old('address', $client->address) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
    <div class="grid grid-cols-3 gap-4">
        <div><label class="block text-sm text-gray-400 mb-1">{{ __('City') }}</label><input type="text" name="city" value="{{ old('city', $client->city) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
        <div><label class="block text-sm text-gray-400 mb-1">{{ __('State') }}</label><input type="text" name="state" value="{{ old('state', $client->state) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
        <div><label class="block text-sm text-gray-400 mb-1">ZIP</label><input type="text" name="zip" value="{{ old('zip', $client->zip) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm"></div>
    </div>
    <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg transition font-semibold">{{ __('Update Client') }}</button>
        <a href="{{ route('admin.clients.index') }}" class="px-8 py-3 text-gray-400 hover:text-white transition font-semibold">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
