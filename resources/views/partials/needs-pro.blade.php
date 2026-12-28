{{-- shown in the lists in place of the data and the buttons of a server that needs Pro --}}
<a href="{{ route('admin.settings.license') }}" title="{{ \App\Support\Host::unavailable() }}" class="inline-flex items-center w-max gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-yellow-900/30 text-yellow-400 border border-yellow-800/50 hover:underline">
    <i class="fa-solid fa-lock"></i> {{ __('Needs Pro') }}
</a>
