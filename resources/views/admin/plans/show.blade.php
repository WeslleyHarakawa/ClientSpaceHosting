@extends('layouts.admin')
@section('header', __('Plan Profile') . ': ' . $plan->name)
@section('content')
<div class="mb-8">
    <a href="{{ route('admin.plans.index') }}" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-2 text-sm font-bold uppercase tracking-wider">
        <i class="fa-solid fa-arrow-left"></i> {{ __('Back to Plans') }}
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Plan Details Card -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-white">{{ __('General Info') }}</h3>
                <a href="{{ route('admin.plans.edit', $plan) }}" class="text-blue-400 hover:text-blue-300 transition">
                    <i class="fa-solid fa-pencil"></i>
                </a>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Plan Name') }}</label>
                    <p class="text-xl font-black text-white">{{ $plan->name }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Monthly Price') }}</label>
                        <p class="text-lg font-bold text-emerald-400">{{ \App\Models\Setting::money($plan->price_monthly, 2) }}</p>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Yearly Price') }}</label>
                        <p class="text-lg font-bold text-emerald-400">{{ \App\Models\Setting::money($plan->price_yearly, 2) }}</p>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Active Subscriptions') }}</label>
                    <p class="text-lg font-bold text-blue-400">{{ $plan->subscriptions_count }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Disk space') }}</label>
                    <p class="text-sm font-bold text-gray-200">{{ $plan->diskLimit() ? $plan->disk_gb.' GB' : '∞' }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('VHost Template') }}</label>
                    <p class="text-sm font-mono text-gray-300 bg-gray-950 px-2 py-1 rounded border border-gray-800">{{ $plan->cp_vhost_template ?: 'Default' }}</p>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ __('Status') }}</label>
                    @if($plan->is_free)
                        <span class="px-2 py-1 rounded-full text-[10px] font-black bg-emerald-900 text-emerald-300 uppercase tracking-widest">{{ __('Free Plan') }}</span>
                    @else
                        <span class="px-2 py-1 rounded-full text-[10px] font-black bg-blue-900 text-blue-300 uppercase tracking-widest">{{ __('Paid Plan') }}</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Plan Description/Features (if any) -->
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 uppercase tracking-widest">{{ __('Pricing Strategy') }}</h3>
            <p class="text-gray-400 text-sm leading-relaxed">
                {{ __('This plan is designed for') }} {{ $plan->name }}{{ __('. It currently serves') }} {{ $plan->subscriptions_count }} users.
                @if($plan->price_monthly > 0)
                    {{ __('The projected monthly revenue from this plan is') }} <strong>{{ \App\Models\Setting::money($plan->price_monthly * $plan->subscriptions_count, 2) }}</strong>.
                @endif
            </p>
        </div>
    </div>

    <!-- Active Subscriptions Table -->
    <div class="lg:col-span-2">
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
            <h3 class="text-lg font-bold text-white mb-6">{{ __('Clients on this Plan') }}</h3>
            @if($subscriptions->count())
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-800">
                        <th class="py-3 text-left text-gray-400">{{ __('Client') }}</th>
                        <th class="py-3 text-left text-gray-400">{{ __('Domain') }}</th>
                        <th class="py-3 text-left text-gray-400">{{ __('Status') }}</th>
                        <th class="py-3 text-right text-gray-400">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($subscriptions as $sub)
                <tr class="border-b border-gray-800/50 hover:bg-gray-800/20 transition group">
                    <td class="py-4">
                        <a href="{{ route('admin.clients.show', $sub->user_id) }}" class="font-bold text-white hover:text-blue-400 transition">{{ $sub->user->name ?? 'N/A' }}</a>
                    </td>
                    <td class="py-4">
                        <a href="https://{{ $sub->domain }}" target="_blank" class="text-blue-400 hover:text-blue-300 transition flex items-center gap-1">
                            {{ $sub->domain }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        </a>
                    </td>
                    <td class="py-4 font-bold">
                        <span class="px-2 py-1 rounded-full text-xs font-bold {{ $sub->status == 'Active' ? 'bg-green-900 text-green-300' : 'bg-red-900 text-red-300' }}">
                            {{ __($sub->status) }}
                        </span>
                    </td>
                    <td class="py-4 text-right">
                        <a href="{{ route('admin.subscriptions.create', ['domain' => $sub->domain]) }}" class="text-gray-500 hover:text-white transition">
                            <i class="fa-solid fa-pencil"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
            <div class="mt-6">
                {{ $subscriptions->links() }}
            </div>
            @else
            <div class="py-12 text-center">
                <i class="fa-solid fa-ghost text-4xl text-gray-800 mb-4 block"></i>
                <p class="text-gray-500">{{ __('No active subscriptions for this plan yet.') }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
