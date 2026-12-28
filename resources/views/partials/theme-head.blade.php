{{-- favicon + theme: dark until the visitor picks light --}}
@if(\App\Support\Brand::favicon() !== '')
<link rel="icon" href="{{ \App\Support\Brand::favicon() }}">
<link rel="apple-touch-icon" href="{{ \App\Support\Brand::favicon() }}">
@elseif(\App\Support\Brand::white())
<link rel="icon" href="data:,">
@else
<link rel="icon" href="/favicon.ico?v=2" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/theme/favicon-32.png?v=2">
<link rel="apple-touch-icon" href="/theme/apple-touch-icon.png?v=2">
@endif
<script>(function(){var t;try{t=localStorage.getItem('cs-theme')}catch(e){}document.documentElement.setAttribute('data-theme',t==='light'?t:'dark')})();</script>
<link rel="stylesheet" href="/theme/theme.css?v={{ filemtime(public_path('theme/theme.css')) }}">
<script defer src="/theme/theme.js?v={{ filemtime(public_path('theme/theme.js')) }}"></script>
@if (!empty($cdn))
@php
    // gray scale as CSS variables, so the light theme can flip it (hover and /opacity classes included)
    $dark = ['50'=>'249 250 251','100'=>'243 244 246','200'=>'229 231 235','300'=>'209 213 219','400'=>'156 163 175','500'=>'107 114 128','600'=>'75 85 99','700'=>'55 65 81','800'=>'31 41 55','900'=>'17 24 39','950'=>'3 7 18'];
    $light = ['50'=>'17 24 39','100'=>'17 24 39','200'=>'31 41 55','300'=>'55 65 81','400'=>'75 85 99','500'=>'100 116 139','600'=>'107 114 128','700'=>'209 213 219','800'=>'229 231 235','900'=>'255 255 255','950'=>'243 244 246'];
@endphp
<style>
html{ @foreach($dark as $k => $v)--cs-g{{ $k }}:{{ $v }};@endforeach }
html[data-theme="light"]{ @foreach($light as $k => $v)--cs-g{{ $k }}:{{ $v }};@endforeach }
</style>
<script>
tailwind.config = { theme: { extend: { colors: { gray: {
@foreach($dark as $k => $v)
    '{{ $k }}': 'rgb(var(--cs-g{{ $k }}) / <alpha-value>)',
@endforeach
} } } } };
</script>
@endif
<style>
    /* scrollbars in the colours of the theme */
    html { --cs-scroll: #334155; --cs-scroll-track: #0b1020; }
    html[data-theme="light"] { --cs-scroll: #c3cad5; --cs-scroll-track: #f3f4f6; }
    * { scrollbar-width: thin; scrollbar-color: var(--cs-scroll) var(--cs-scroll-track); }
    .cs-lang { position: relative; margin-right: 8px; }
    .cs-lang summary { display: flex; align-items: center; gap: 6px; list-style: none; cursor: pointer; border: 1px solid rgba(127,127,127,.35); border-radius: 999px; box-sizing: border-box; height: 2.25rem; padding: 0 14px; font-size: 13px; font-weight: 700; line-height: 1.2; user-select: none; }
    .cs-lang summary::-webkit-details-marker { display: none; }
    .cs-lang-menu { position: absolute; right: 0; top: calc(100% + 8px); z-index: 60; display: grid; grid-template-columns: 1fr 1fr; gap: 4px; width: 300px; max-width: calc(100vw - 32px); padding: 8px; border-radius: 12px; border: 1px solid rgba(127,127,127,.3); background: #fff; color: #374151; box-shadow: 0 12px 32px rgba(0,0,0,.25); text-align: left; }
    .cs-lang-menu a { display: block; padding: 9px 12px; border-radius: 8px; font-size: 14px; font-weight: 400; color: inherit; text-decoration: none; }
    .cs-lang-menu a:hover, .cs-lang-menu a.on { background: rgba(59,130,246,.14); color: #2563eb; }
    .cs-lang-menu a.on { font-weight: 700; }
    html[data-theme="dark"] .cs-lang-menu { background: #0d1117; color: #c9d1d9; }
    html[data-theme="dark"] .cs-lang-menu a.on, html[data-theme="dark"] .cs-lang-menu a:hover { color: #60a5fa; }
    .cs-lang.cs-toggle-float { position: fixed; top: 1rem; right: calc(1rem + 2.25rem + 8px); margin: 0; z-index: 60; }
    @media (max-width: 640px) { .cs-lang-menu { position: fixed; left: 16px; right: 16px; top: 72px; width: auto; max-width: none; } }
</style>
