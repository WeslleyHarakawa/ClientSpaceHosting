<details class="cs-lang {{ $class ?? '' }}">
    <summary aria-label="{{ __('Language') }}" title="{{ __('Language') }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2c3 3 4 6.3 4 10s-1 7-4 10c-3-3-4-6.3-4-10s1-7 4-10z"/></svg>
        <span>{{ strtoupper(app()->getLocale() === 'zh_CN' ? 'zh' : substr(app()->getLocale(), -2)) }}</span>
    </summary>
    <div class="cs-lang-menu">
        @foreach (config('clientspace.locales') as $code => $name)
            <a href="{{ request()->fullUrlWithQuery(['lang' => ['pt_BR' => 'br', 'zh_CN' => 'zh'][$code] ?? $code]) }}" lang="{{ str_replace('_', '-', $code) }}" @class(['on' => app()->getLocale() === $code])>{{ $name }}</a>
        @endforeach
    </div>
</details>
@once
<script>
    document.addEventListener('click', function (e) { document.querySelectorAll('details.cs-lang[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('details.cs-lang[open]').forEach(function (d) { d.open = false; }); });
</script>
@endonce
