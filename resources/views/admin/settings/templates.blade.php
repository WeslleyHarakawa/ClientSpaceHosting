@extends('layouts.admin')
@section('header', __('Page Templates'))
@section('content')
<div class="space-y-12 w-full">
    <!-- Default Homepage -->
    <section class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl">
        <h3 class="text-xl font-bold text-white mb-2 flex items-center gap-3">
             <div class="w-10 h-10 rounded-xl bg-cyan-600/20 text-cyan-400 flex items-center justify-center">
                <i class="fa-solid fa-house-chimney"></i>
            </div>
            {{ __('Default Hosting Homepage') }}
        </h3>
        <p class="text-sm text-gray-500 mb-6 font-medium">{{ __('This template is deployed as') }} <code class="text-blue-400 font-bold bg-blue-900/20 px-1.5 py-0.5 rounded">index.html</code> {{ __('for all new non-WordPress accounts.') }}</p>
        
        <form action="{{ route('admin.settings.updateHomepage') }}" method="POST" class="space-y-4">
            @csrf
            @include('partials.rich-editor', ['name' => 'homepage_html', 'value' => $homepageHtml])
            <div class="flex items-center gap-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-xl transition text-xs font-bold uppercase tracking-widest">{{ __('Update Homepage') }}</button>
                <a href="/default-index.html" target="_blank" class="text-[10px] font-black text-gray-500 hover:text-blue-400 uppercase tracking-widest transition flex items-center gap-2">
                    {{ __('Preview Current') }} <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </div>
        </form>
    </section>

    <!-- Suspended Page -->
    <section class="bg-gray-900/40 border border-gray-800 rounded-2xl p-8 backdrop-blur-sm shadow-xl border-l-4 border-l-rose-600">
        <h3 class="text-xl font-bold text-white mb-2 flex items-center gap-3">
             <div class="w-10 h-10 rounded-xl bg-rose-600/20 text-rose-400 flex items-center justify-center">
                <i class="fa-solid fa-ban"></i>
            </div>
            {{ __('Suspended Site Notice') }}
        </h3>
        <p class="text-sm text-gray-500 mb-6 font-medium">{{ __('Displayed when an account status is set to') }} <span class="text-rose-400 font-bold uppercase">{{ __('Suspended') }}</span>.</p>
        
        <form action="{{ route('admin.settings.updateSuspended') }}" method="POST" class="space-y-4">
            @csrf
            @include('partials.rich-editor', ['name' => 'suspended_html', 'value' => $suspendedHtml])
            <div class="flex items-center gap-6">
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white px-8 py-3 rounded-xl transition text-xs font-bold uppercase tracking-widest">{{ __('Update Suspended Page') }}</button>
                <a href="/suspended-index.html" target="_blank" class="text-[10px] font-black text-gray-500 hover:text-rose-400 uppercase tracking-widest transition flex items-center gap-2">
                    {{ __('Preview Current') }} <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </div>
        </form>
    </section>
</div>
@endsection
