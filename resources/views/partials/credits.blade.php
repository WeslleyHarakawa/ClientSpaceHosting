{{-- Full credits in the admin area only; pages seen by an installation's customers just link to the project. --}}
<div class="cs-credits">
@if(\App\Support\Brand::$pro)
    <span>© {{ date('Y') }} {{ \App\Support\Brand::name() }}. {{ __('All rights reserved.') }}</span>
    <span class="cs-links"><a href="https://clientspace.info" target="_blank" rel="noopener">{{ \App\Support\Brand::white() ? 'Powered by ClientSpace' : 'clientspace.info' }}</a></span>
@elseif($admin ?? false)
    <span>© {{ date('Y') }} <a href="https://clientspace.info" target="_blank" rel="noopener">ClientSpace Hosting</a>. {{ __('All rights reserved.') }}</span>
    <span>{{ __('Developed by') }} <a href="https://github.com/WeslleyHarakawa" target="_blank" rel="noopener">Weslley Harakawa</a>.</span>
    <a class="cs-coffee" href="https://buymeacoffee.com/weslleyharakawa" target="_blank" rel="noopener">♡ {{ __('Buy me a coffee') }}</a>
    <span class="cs-links"><a href="https://github.com/WeslleyHarakawa/ClientSpaceHosting" target="_blank" rel="noopener">GitHub</a><a href="https://github.com/WeslleyHarakawa/ClientSpaceHosting/blob/main/LICENSE" target="_blank" rel="noopener">MIT License</a></span>
@else
    <span class="cs-links"><a href="https://clientspace.info" target="_blank" rel="noopener">ClientSpace Hosting</a><a href="https://github.com/WeslleyHarakawa/ClientSpaceHosting" target="_blank" rel="noopener">GitHub</a></span>
@endif
</div>
<style>
    .cs-credits { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 6px 36px; width: 100%; padding: 14px 20px; font-size: 12px; line-height: 1.6; opacity: .75; }
    .cs-credits a { text-decoration: underline; text-underline-offset: 3px; }
    .cs-credits .cs-links a { margin-right: 16px; }
    .cs-credits .cs-links a:last-child { margin-right: 0; }
    .cs-credits a.cs-coffee { color: #3b82f6; font-weight: 700; text-decoration: none; }
</style>
