@extends('layouts.admin')
@section('header', __('Updates'))
@section('content')

@if(session('success'))
    <div class="mb-6 px-5 py-4 bg-green-900/30 border border-green-700/50 text-green-300 rounded-xl text-sm">{{ session('success') }}</div>
@endif

<div class="max-w-4xl bg-gray-900/50 border border-gray-800 rounded-2xl px-7 py-6 space-y-6">
    <h3 class="text-lg font-bold text-white flex items-center gap-3">
        <i class="fa-solid fa-rotate"></i> {{ __('Updates') }}
        <span class="text-xs font-bold px-3 py-1 rounded-full bg-blue-600/20 text-blue-400">v{{ $current }}</span>
        <a href="https://clientspace.info/changelog/" target="_blank" rel="noopener" class="text-xs font-normal text-blue-400 underline">Changelog</a>
    </h3>

    <form method="POST" action="{{ route('admin.settings.updates.save') }}" class="space-y-4">
        @csrf
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="auto_update" value="1" @checked($auto) class="mt-1 rounded bg-gray-800 border-gray-600 text-blue-600">
            <span>
                <span class="block font-bold text-white">{{ __('Update automatically') }}</span>
                <span class="block text-sm text-gray-400">{{ __('When a new version is out, this installation updates itself within a day: database backup, new code, dependencies and migrations. When off, use the Update now button.') }}</span>
            </span>
        </label>
        <button class="px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold">{{ __('Save settings') }}</button>
    </form>

    <div class="flex flex-wrap items-center gap-4 border-t border-gray-800 pt-5">
        <a href="{{ route('admin.settings.updates', ['check' => 1]) }}" class="px-5 py-2.5 rounded-lg border border-blue-500 text-blue-400 text-sm font-bold">{{ __('Check for updates') }}</a>
        @if($checked)
            @if(! $latest)
                <span class="text-sm text-amber-400">{{ __('Could not reach GitHub. Try again later.') }}</span>
            @elseif(\App\Support\Updates::newer($latest))
                <span class="text-sm text-white">{{ __('New version available:') }} <strong>v{{ $latest }}</strong></span>
                <form method="POST" action="{{ route('admin.settings.updates.run') }}">
                    @csrf
                    <button class="px-5 py-2.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-bold">{{ __('Update now') }}</button>
                </form>
            @else
                <span class="text-sm text-green-400">{{ __('You have the latest version.') }}</span>
            @endif
        @endif
    </div>

    <p class="text-sm text-gray-400">{{ __('Or run this on the server, as root:') }}
        <code class="ml-1 px-2 py-1 rounded bg-gray-800 text-gray-200">curl -fsSL https://clientspace.info/update | sudo bash</code></p>

    @if($log)
        <pre class="text-xs text-gray-400 bg-black/40 rounded-lg p-4 overflow-x-auto">{{ $log }}</pre>
    @endif
</div>
@endsection
