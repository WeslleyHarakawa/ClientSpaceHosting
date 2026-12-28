{{-- in place of the disk space field of a plan, without Pro --}}
<div class="flex items-center gap-2 mb-1">
    <span class="text-sm text-gray-400">{{ __('Disk space (GB)') }}</span>
    <a href="{{ route('admin.settings.license') }}" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-yellow-900/30 text-yellow-400 border border-yellow-800/50 hover:underline"><i class="fa-solid fa-lock"></i> {{ __('Needs Pro') }}</a>
</div>
<input type="text" disabled value="∞" aria-label="{{ __('Disk space (GB)') }}" class="w-full bg-gray-800 border border-gray-700 text-gray-500 rounded-lg px-4 py-2.5 text-sm cursor-not-allowed">
<p class="text-xs text-gray-500 mt-1">{{ __('Limiting the disk space of a plan needs Pro. Without it, every plan is unlimited.') }}</p>
