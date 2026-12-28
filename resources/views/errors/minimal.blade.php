{{-- error pages: on their own (no database, no CDN), dark until the visitor picks light --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<script>(function(){var t;try{t=localStorage.getItem('cs-theme')}catch(e){}document.documentElement.setAttribute('data-theme',t==='light'?t:'dark')})();</script>
<style>
:root { color-scheme: dark; --bg: #030712; --ink: #f3f4f6; --muted: #9ca3af; --line: #374151; }
:root[data-theme=light] { color-scheme: light; --bg: #f3f4f6; --ink: #111827; --muted: #4b5563; --line: #d1d5db; }
body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg); color: var(--muted); font: 18px/1.5 system-ui, sans-serif; }
main { display: flex; align-items: center; padding: 24px; }
b { color: var(--ink); padding-right: 16px; margin-right: 16px; border-right: 1px solid var(--line); }
</style>
</head>
<body><main><b>@yield('code')</b><span>@yield('message')</span></main></body>
</html>
