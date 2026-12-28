@extends('layouts.admin')
@section('header', __('Import Existing Host'))
@section('content')
<form action="{{ route('admin.subscriptions.importHosts') }}" method="POST" class="max-w-lg space-y-4">
    @csrf
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Domain Name') }}</label><input type="text" name="domain" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="example.com" required></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Assign to Server') }}</label><select name="server_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">@foreach($servers as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->hostname_or_ip }})</option>@endforeach</select></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Assign Plan') }}</label><select name="plan_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">@foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
    <div><label class="block text-sm text-gray-400 mb-1">{{ __('Assign to Client') }}</label><select name="user_id" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></div>
    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg transition text-sm font-medium">{{ __('Import Host') }}</button>
</form>
@endsection
