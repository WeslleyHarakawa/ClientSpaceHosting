{{-- one line of a record: label, value, and what can be done with it (copy, secret, link) --}}
@php
    $value = (string) ($value ?? '');
    $mono = $mono ?? (($copy ?? false) || ($secret ?? false));
@endphp
<div class="min-w-0 {{ $class ?? '' }}">
    <p class="text-xs font-semibold text-gray-500 mb-1">{{ $label }}</p>
    @if($value === '')
        <p class="text-sm text-gray-500">{{ $empty ?? '—' }}</p>
    @else
        <div class="flex items-center gap-2" @if($secret ?? false) x-data="{ show: false }" @endif>
            @if($link ?? null)
                <a href="{{ $link }}" class="text-sm font-semibold text-blue-400 hover:underline" style="overflow-wrap:anywhere" @if($blank ?? false) target="_blank" rel="noopener" @endif>{{ $value }}</a>
            @elseif($secret ?? false)
                <code class="text-sm text-white bg-gray-950 px-2 py-1 rounded border border-gray-800 flex-1 min-w-0" style="overflow-wrap:anywhere" x-text="show ? @js($value) : '••••••••••••'">••••••••••••</code>
                <button type="button" @click="show = !show" class="text-gray-400 hover:text-blue-400 transition p-1" aria-label="{{ __('Show or hide') }}" title="{{ __('Show or hide') }}"><i class="fa-solid" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i></button>
            @elseif($mono)
                <code class="text-sm text-white bg-gray-950 px-2 py-1 rounded border border-gray-800 flex-1 min-w-0" style="overflow-wrap:anywhere">{{ $value }}</code>
            @else
                <p class="text-sm font-semibold text-gray-200" style="overflow-wrap:anywhere">{{ $value }}</p>
            @endif
            @if(($copy ?? false) || ($secret ?? false))
                <button type="button" x-data="{ ok: false }" @click="navigator.clipboard.writeText(@js($value)).then(() => { ok = true; setTimeout(() => ok = false, 1500) })" class="text-gray-400 hover:text-blue-400 transition p-1" aria-label="{{ __('Copy') }}" title="{{ __('Copy') }}"><i class="fa-solid" :class="ok ? 'fa-check text-green-400' : 'fa-copy'"></i></button>
            @endif
        </div>
    @endif
</div>
