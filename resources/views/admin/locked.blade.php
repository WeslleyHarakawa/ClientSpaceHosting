@extends('layouts.admin')
@section('header', $subscription?->domain ?? $server->name)
@section('content')
@php($back = $subscription ? route('admin.subscriptions.index') : route('admin.servers.index'))
<div style="display:grid">
    {{-- drawn, not hidden: none of the real data is in this page --}}
    <div aria-hidden="true" class="grid grid-cols-1 xl:grid-cols-2 gap-6 select-none pointer-events-none" style="grid-area:1/1;align-content:start;min-width:0;filter:blur(7px);opacity:.55">
        @foreach([4, 3, 3, 4] as $rows)
        <div class="bg-gray-900/40 border border-gray-800 rounded-2xl p-6">
            <div class="h-5 w-40 bg-gray-700 rounded mb-6"></div>
            <div class="grid grid-cols-2 gap-5">
                @for($i = 0; $i < $rows * 2; $i++)
                <div><div class="h-3 w-20 bg-gray-800 rounded mb-2"></div><div class="h-6 bg-gray-700 rounded" style="width:{{ 55 + ($i * 13) % 40 }}%"></div></div>
                @endfor
            </div>
        </div>
        @endforeach
    </div>
    <div class="relative flex justify-center items-start px-2" style="grid-area:1/1;min-width:0;padding-top:clamp(12px, 6vh, 72px)">
        <div class="bg-gray-900 border border-gray-700 rounded-2xl p-6 sm:p-8 shadow-xl text-center w-full" style="max-width:34rem">
            <span class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-yellow-900/30 text-yellow-400 border border-yellow-800/50 text-xl mb-4"><i class="fa-solid fa-lock"></i></span>
            <h3 class="text-xl font-bold text-white mb-3">{{ __('Unlock it with ClientSpace Pro') }}</h3>
            <p class="text-sm text-gray-300 mb-3" style="overflow-wrap:anywhere">{{ $subscription
                ? __('The hosting :domain is on another VPS, ":server". The free edition only manages the VPS where this panel is installed, so its data and its management are locked.', ['domain' => $subscription->domain, 'server' => $server->name])
                : __('":server" is another VPS. The free edition only manages the VPS where this panel is installed, so its data and its management are locked.', ['server' => $server->name]) }}</p>
            <p class="text-sm text-gray-400 mb-6">{{ __('The sites stay online and nothing was deleted. With Pro active, everything opens again by itself.') }}</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('admin.settings.license') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl"><i class="fa-solid fa-unlock mr-2"></i>{{ __('Unlock with Pro') }}</a>
                <a href="{{ $back }}" class="bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">{{ __('Back') }}</a>
            </div>
            @unless($subscription)
            <details class="mt-6 pt-5 border-t border-gray-800 text-left" @if(request()->boolean('remove')) open @endif>
                <summary class="text-sm font-semibold text-rose-400 cursor-pointer text-center">{{ __('I do not want Pro: remove this VPS from the panel') }}</summary>
                <ul class="text-sm text-gray-300 mt-4 mb-4 space-y-2 list-disc pl-5">
                    <li class="font-bold text-white">{{ __('The hostings are not deleted. Only the access of this panel to the VPS is removed.') }}</li>
                    <li>{{ __('The sites, databases and files stay on the VPS, online, and you keep managing them in its CloudPanel.') }}</li>
                    <li>{{ __('This panel stops showing the hostings of that VPS (:count), to you and to the clients, and stops invoicing them.', ['count' => $server->subscriptions()->count()]) }}</li>
                    <li>{{ __('Your clients and the invoices you already have stay here.') }}</li>
                    <li>{{ __('The due dates and passwords saved here for those hostings are lost. If you get Pro later, add the VPS again and import its sites.') }}</li>
                </ul>
                <form method="POST" action="{{ route('admin.servers.destroy', $server) }}">
                    @csrf
                    @method('DELETE')
                    <label for="confirm_name" class="block text-sm text-gray-300 mb-2">{{ __('To confirm, write the name of the server:') }} <b class="text-white">{{ $server->name }}</b></label>
                    <input id="confirm_name" name="confirm_name" required autocomplete="off" class="w-full bg-gray-950 border border-gray-700 rounded-xl px-4 py-2.5 text-sm text-white mb-3">
                    <button class="w-full bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl"><i class="fa-solid fa-trash-can mr-2"></i>{{ __('Remove only the access to this VPS') }}</button>
                </form>
            </details>
            @endunless
        </div>
    </div>
</div>
@endsection
