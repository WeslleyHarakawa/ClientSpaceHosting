@extends('layouts.admin')
@section('header', __('Orphan Hosts'))
@section('content')
<div class="w-full">
    <p class="text-gray-400 mb-6">{{ __('Sites that exist in CloudPanel but are not in ClientSpace yet. Choose the client and the plan, then import them. Nothing changes in CloudPanel.') }}</p>

    @if($errors->any())
        <div class="bg-rose-900/20 border border-rose-800/40 text-rose-300 text-sm rounded-xl p-4 mb-6">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
        @foreach([[__('Orphan Hosts'), count($orphans)], [__('Managed Hosts'), $managedCount], [__('Active Servers'), $servers->count()]] as [$label, $value])
        <div class="p-5 bg-gray-900 border border-gray-800 rounded-xl">
            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ $label }}</p>
            <h4 class="text-3xl font-black text-white mt-2">{{ $value }}</h4>
        </div>
        @endforeach
    </div>

    @if(count($orphans))
    <form action="{{ route('admin.subscriptions.sync.action') }}" method="POST" x-data="{ all: true }" class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
        @csrf
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-xs text-gray-500 uppercase tracking-widest border-b border-gray-800">
                        <th class="py-3 pr-3 text-left w-8"><input type="checkbox" checked x-model="all" @change="$root.querySelectorAll('input[name=\'sites[]\']').forEach(c => c.checked = all)"></th>
                        <th class="py-3 pr-3 text-left">{{ __('Domain') }} / {{ __('Server') }}</th>
                        <th class="py-3 pr-3 text-left">{{ __('Site User') }}</th>
                        <th class="py-3 pr-3 text-left">{{ __('Type') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orphans as $site)
                    <tr class="border-b border-gray-800/60">
                        <td class="py-3 pr-3"><input type="checkbox" name="sites[]" value="{{ $site['key'] }}" checked></td>
                        <td class="py-3 pr-3 font-bold text-white">{{ $site['domain'] }}<div class="text-[11px] font-normal text-gray-500">{{ $site['server']->hostname_or_ip }}</div></td>
                        <td class="py-3 pr-3 text-gray-400">{{ $site['cp_user'] }}</td>
                        <td class="py-3 pr-3 text-gray-400">{{ ['wordpress' => 'WordPress', 'php' => 'PHP', 'nodejs' => 'Node.js', 'static' => 'Static HTML', 'python' => 'Python', 'reverse-proxy' => 'Reverse Proxy'][$site['type']] ?? $site['type'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
            <label class="block">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ __('Client') }}</span>
                <select name="user_id" class="mt-2 w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-gray-200">
                    @foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>@endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ __('Plan') }}</span>
                <select name="plan_id" class="mt-2 w-full bg-gray-950 border border-gray-800 rounded-xl px-4 py-3 text-gray-200">
                    @foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach
                </select>
            </label>
        </div>

        <button class="mt-6 w-full py-4 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-black flex items-center justify-center gap-3">
            <i class="fa-solid fa-cloud-arrow-down"></i> {{ __('Import selected hosts') }}
        </button>
    </form>
    @else
    <div class="bg-gray-900 border border-gray-800 rounded-2xl p-8 text-center text-gray-400">
        {{ __('No orphan hosts: every CloudPanel site is already in ClientSpace.') }}
    </div>
    @endif
</div>
@endsection
