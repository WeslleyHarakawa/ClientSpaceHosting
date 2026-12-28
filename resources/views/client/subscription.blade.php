<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $subscription->domain }} {{ __('— Account Details') }}</h2>
    </x-slot>
    <div class="py-12" x-data="{ showChangePassword: false, showChangeDbPassword: false, showChangeWpPassword: false }">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="text-blue-600 hover:text-blue-800 text-sm mb-4 inline-block">{{ __('← Back to Dashboard') }}</a>

        @if(session('success'))<div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 text-sm rounded-lg">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">{{ session('error') }}</div>@endif

        @foreach($errors->all() as $e)<div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">{{ $e }}</div>@endforeach
        @if($subscription->status === 'Suspended' && $subscription->suspended_by === 'overdue')
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">{{ __('Suspended because of an unpaid invoice. Nothing was deleted: pay it and the site comes back online.') }} <a href="{{ route('client.invoices') }}" class="underline font-bold">{{ __('Invoices') }}</a></div>
        @endif

        <!-- Status Banner -->
        <div class="mb-6 p-4 rounded-lg {{ $subscription->status == 'Active' ? 'bg-green-50 border border-green-200' : ($subscription->status == 'Provisioning' ? 'bg-yellow-50 border border-yellow-200' : 'bg-red-50 border border-red-200') }}">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-lg {{ $subscription->status == 'Active' ? 'text-green-800' : ($subscription->status == 'Provisioning' ? 'text-yellow-800' : 'text-red-800') }}">
                        <a href="https://{{ $subscription->domain }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $subscription->domain }}</a>
                    </h3>
                    <p class="text-sm {{ $subscription->status == 'Active' ? 'text-green-600' : ($subscription->status == 'Provisioning' ? 'text-yellow-600' : 'text-red-600') }}">{{ __('Status:') }} {{ __($subscription->status) }} {{ __('| Plan:') }} {{ $subscription->plan->name ?? 'N/A' }} {{ __('| Next Due:') }} {{ $subscription->next_due_date?->format(\App\Models\Setting::dateFormat()) ?? '—' }}</p>
                </div>
                <span class="px-3 py-1.5 rounded-full text-sm font-bold {{ $subscription->status == 'Active' ? 'bg-green-100 text-green-700' : ($subscription->status == 'Provisioning' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">{{ __($subscription->status) }}</span>
            </div>
        </div>

        @if($subscription->status == 'Provisioning')
        <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800" x-init="setTimeout(() => window.location.reload(), 3000)">
            <div class="flex items-center gap-3">
                <svg class="animate-spin h-5 w-5 text-yellow-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                <div>
                    <p class="font-semibold">{{ __('Your hosting is being set up...') }}</p>
                    <p>{{ __('This page will automatically refresh every 3 seconds until ready.') }}</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Access Details -->
        <div class="bg-white shadow-sm rounded-xl border divide-y">
            <div class="p-5 text-sm text-gray-700 space-y-2" id="disk">
                <h4 class="font-bold text-gray-800 mb-3 text-sm uppercase tracking-wider">{{ __('Disk space') }}</h4>
                @if($subscription->disk() === null)
                    <p class="text-gray-500">{{ __('Not measured yet. It is measured every three hours.') }}</p>
                @else
                    <p>{{ __('This site') }}: <strong>{{ \App\Support\Disk::human($subscription->disk()) }}</strong> ({{ __('files') }} {{ \App\Support\Disk::human($subscription->disk_files) }}, {{ __('databases') }} {{ \App\Support\Disk::human($subscription->disk_db) }})</p>
                    @if($subscription->plan)
                        @include('partials.disk-bar', ['label' => __('All your sites on :plan', ['plan' => $subscription->plan->name]), 'used' => \App\Support\Disk::used($subscription->user_id, $subscription->plan_id), 'limit' => $subscription->plan->diskLimit()])
                    @endif
                    <p class="text-xs text-gray-500">{{ __('Measured :when. It is measured every three hours.', ['when' => $subscription->disk_at->diffForHumans()]) }}</p>
                @endif
            </div>

            @if($subscription->site_type === 'wordpress' && $subscription->wp_user)
            <!-- WordPress Access -->
            <div class="p-5 bg-blue-50/30">
                <h4 class="font-bold text-blue-800 mb-3 flex items-center gap-2 text-sm uppercase tracking-wider">
                    <svg class="w-4 h-4 text-blue-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12.158 12.786l-2.698 7.84c.806.236 1.657.365 2.54.365 1.047 0 2.051-.181 2.986-.51-.102-.23-.513-1.325-.275-2.146l2.378-6.621c-1.129 3.08-2.68 7.151-2.68 7.151l-2.251-6.079zm.165-2.257c.504 0 .911.393.911.879 0 .445-.297.809-.726.868l-.134.011c-.504 0-.912-.393-.912-.879 0-.486.408-.879.912-.879zm-7.632.493c.319 0 .546.546.546.865 0 .23-.042.441-.122.637l2.846 8.35c-2.88-1.587-4.838-4.665-4.838-8.199 0-.879.13-1.728.374-2.528l1.194.875zm9.524 0c.263 0 .463.315.463.63 0 .15-.042.274-.102.39l-1.077 3.033-1.638-4.864c.54-.04 1.109-.189 1.109-1.109 0-.03-.001-.06-.002-.09l1.247 1.01zm-5.462-1.922c.504 0 .911.393.911.879 0 .486-.408.879-.911.879s-.912-.393-.912-.879.408-.879.912-.879zM12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0z"/></svg>
                    {{ __('WordPress Admin') }}
                </h4>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Admin URL') }}</span><a href="https://{{ $subscription->domain }}/wp-admin" target="_blank" class="text-blue-600 hover:underline">https://{{ $subscription->domain }}/wp-admin</a></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Username') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-blue-100/50 px-2 py-0.5 rounded text-blue-900">{{ $subscription->wp_user }}</code><button onclick="copyText(@js($subscription->wp_user))" class="ml-2 text-blue-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Password') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-blue-100/50 px-2 py-0.5 rounded text-blue-900">{{ $subscription->wp_password }}</code><button onclick="copyText(@js($subscription->wp_password))" class="ml-2 text-blue-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                </div>
                <!-- Change WP Password -->
                <div class="mt-3 pt-3 border-t border-blue-100">
                    <button @click="showChangeWpPassword = !showChangeWpPassword" class="text-xs text-blue-600 hover:text-blue-800 font-medium">{{ __('Change Admin Password') }}</button>
                    <form x-show="showChangeWpPassword" x-cloak method="POST" action="{{ route('client.subscription.changeWpPassword', $subscription) }}" class="mt-2 flex items-center gap-2">
                        @csrf
                        <input type="password" name="new_wp_password" placeholder="{{ __('New WP password') }}" required minlength="8" class="text-sm border border-blue-200 rounded-lg px-3 py-1.5 flex-1 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg hover:bg-blue-700 transition font-medium">{{ __('Update') }}</button>
                    </form>
                </div>
            </div>
            @endif

            <!-- SSH / SFTP -->
            <div class="p-5">
                <h4 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm uppercase tracking-wider">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0 0 21 17.25V6.75A2.25 2.25 0 0 0 18.75 4.5H5.25A2.25 2.25 0 0 0 3 6.75v10.5A2.25 2.25 0 0 0 5.25 20.25Z"/></svg>
                    {{ __('SSH / SFTP Access') }}
                </h4>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Host') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->server->hostname_or_ip ?? '—' }}</code><button onclick="copyText(@js($subscription->server->hostname_or_ip ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Port') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">22</code><button onclick="copyText('22')" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Username') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->cp_user ?? '—' }}</code><button onclick="copyText(@js($subscription->cp_user ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Password') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->cp_password ?? '—' }}</code><button onclick="copyText(@js($subscription->cp_password ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                </div>
                <!-- Change SSH/FTP Password -->
                <div class="mt-3 pt-3 border-t border-gray-100">
                    <button @click="showChangePassword = !showChangePassword" class="text-xs text-blue-600 hover:text-blue-800 font-medium">{{ __('Change Password') }}</button>
                    <form x-show="showChangePassword" x-cloak method="POST" action="{{ route('client.subscription.changePassword', $subscription) }}" class="mt-2 flex items-center gap-2">
                        @csrf
                        <input type="password" name="new_password" placeholder="{{ __('New password (min 8 chars)') }}" required minlength="8" class="text-sm border border-gray-300 rounded-lg px-3 py-1.5 flex-1 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg hover:bg-blue-700 transition font-medium">{{ __('Update') }}</button>
                    </form>
                </div>
            </div>

            <!-- FTP -->
            <div class="p-5">
                <h4 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm uppercase tracking-wider">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                    {{ __('FTP Access') }}
                </h4>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Host') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->server->hostname_or_ip ?? '—' }}</code><button onclick="copyText(@js($subscription->server->hostname_or_ip ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Port') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">21</code><button onclick="copyText('21')" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Username') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->cp_user ?? '—' }}</code><button onclick="copyText(@js($subscription->cp_user ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Password') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->cp_password ?? '—' }}</code><button onclick="copyText(@js($subscription->cp_password ?? ''))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Document Root') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-xs text-gray-800">/home/{{ $subscription->cp_user }}/htdocs/{{ $subscription->domain }}</code><button onclick="copyText(@js("/home/{$subscription->cp_user}/htdocs/{$subscription->domain}"))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                </div>
            </div>

            @if($subscription->db_name)
            <!-- Database -->
            <div class="p-5">
                <h4 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm uppercase tracking-wider">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125"/></svg>
                    {{ __('Database Access') }}
                </h4>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Host') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">127.0.0.1</code><button onclick="copyText('127.0.0.1')" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Database') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->db_name }}</code><button onclick="copyText(@js($subscription->db_name))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Username') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->db_user }}</code><button onclick="copyText(@js($subscription->db_user))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                    <div class="flex items-center"><span class="text-gray-500 shrink-0" style="width:7.5rem">{{ __('Password') }}</span><code style="min-width:0;overflow-wrap:anywhere" class="bg-gray-100 px-2 py-0.5 rounded text-gray-800">{{ $subscription->db_password }}</code><button onclick="copyText(@js($subscription->db_password))" class="ml-2 text-gray-400 hover:text-blue-600 transition" title="{{ __('Copy') }}"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg></button></div>
                </div>
                <!-- Change DB Password -->
                <div class="mt-3 pt-3 border-t border-gray-100">
                    <button @click="showChangeDbPassword = !showChangeDbPassword" class="text-xs text-blue-600 hover:text-blue-800 font-medium">{{ __('Change Database Password') }}</button>
                    @if($subscription->site_type !== 'wordpress')<p x-show="showChangeDbPassword" x-cloak class="text-xs text-gray-500 mt-2">{{ __('Write the new password in the configuration of your site too, or it loses the database.') }}</p>@endif
                    <form x-show="showChangeDbPassword" x-cloak method="POST" action="{{ route('client.subscription.changeDbPassword', $subscription) }}" class="mt-2 flex items-center gap-2">
                        @csrf
                        <input type="password" name="new_db_password" placeholder="{{ __('New DB password (min 8 chars)') }}" required minlength="8" class="text-sm border border-gray-300 rounded-lg px-3 py-1.5 flex-1 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg hover:bg-blue-700 transition font-medium">{{ __('Update') }}</button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Quick Links -->
            <div class="p-5">
                <h4 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm uppercase tracking-wider">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m9.07-9.07 1.757-1.757a4.5 4.5 0 0 1 6.364 6.364l-4.5 4.5a4.5 4.5 0 0 1-7.244-1.242"/></svg>
                    {{ __('Quick Links') }}
                </h4>
                <div class="space-y-1 text-sm">
                    <a href="https://{{ $subscription->domain }}" target="_blank" class="flex items-center justify-between p-2 rounded-lg hover:bg-blue-50 transition text-blue-600">{{ __('Visit Website') }} <span>→</span></a>
                    @if($subscription->site_type === 'wordpress')
                    <a href="https://{{ $subscription->domain }}/wp-admin" target="_blank" class="flex items-center justify-between p-2 rounded-lg hover:bg-blue-50 transition text-blue-600">{{ __('WordPress Admin') }} <span>→</span></a>
                    @endif
                    @if($subscription->db_name)
                    <a href="{{ $subscription->server?->panelUrl() ?? config('clientspace.cloudpanel_url') }}/pma" target="_blank" class="flex items-center justify-between p-2 rounded-lg hover:bg-blue-50 transition text-blue-600">{{ __('phpMyAdmin') }} <span>→</span></a>
                    @endif
                    <a href="{{ $subscription->server?->panelUrl() ?? config('clientspace.cloudpanel_url') }}" target="_blank" class="flex items-center justify-between p-2 rounded-lg hover:bg-blue-50 transition text-blue-600">CloudPanel <span>→</span></a>
                </div>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="mt-6 bg-red-50 border border-red-100 rounded-xl p-5">
            <h4 class="text-sm font-bold text-red-800 uppercase tracking-wider mb-2">{{ __('Danger Zone') }}</h4>
            <p class="text-xs text-red-600 mb-4">{{ __('Once you request deletion, an administrator will review and permanently remove your hosting account and all its data.') }}</p>
            @if($subscription->delete_requested)
                <div class="bg-red-100 text-red-800 px-4 py-2 rounded-lg text-sm font-medium">{{ __('Deletion has been requested and is pending administrator approval.') }}</div>
            @else
                <form method="POST" action="{{ route('client.subscription.requestDelete', $subscription) }}" onsubmit="return confirm(@js(__('Are you sure? This asks for the permanent deletion of your website and all its data.')))">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white text-xs px-4 py-2 rounded-lg hover:bg-red-700 transition font-bold uppercase">{{ __('Request Host Deletion') }}</button>
                </form>
            @endif
        </div>

        <!-- Copy notification -->
        <div id="copy-toast" class="fixed bottom-4 right-4 bg-gray-900 text-white text-sm px-4 py-2 rounded-lg shadow-lg transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none z-50">{{ __('Copied!') }}</div>
    </div></div>

    <script>
    function copyText(text) {
        navigator.clipboard.writeText(text).then(() => {
            const toast = document.getElementById('copy-toast');
            toast.classList.remove('translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 1500);
        });
    }
    </script>
</x-app-layout>
