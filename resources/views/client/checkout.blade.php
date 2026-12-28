<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Checkout —') }} {{ $plan->name }}</h2>
    </x-slot>
    <div class="py-12"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($errors->any())
            <div class="mb-4 p-4 text-red-700 bg-red-100 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif

        <!-- Order Summary -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 mb-6">
            <div class="flex justify-between items-center">
                <div><h3 class="font-bold text-blue-900">{{ $plan->name }}</h3><p class="text-sm text-blue-700">{{ $plan->description }}</p></div>
                <div class="text-right"><p class="text-3xl font-black text-blue-900">{{ \App\Models\Setting::money($plan->price_monthly, 2) }}</p><p class="text-xs text-blue-600">{{ __('per month') }}</p></div>
            </div>
        </div>

        <div class="mb-6 text-sm text-gray-600">
            @include('partials.plan-usage', ['plan' => $plan])
        </div>

        @php $first = collect($plan->allowed_site_types ?? ['php', 'wordpress', 'static'])->first() ?? 'redirect'; @endphp
        <form action="{{ route('client.checkout.process') }}" method="POST" class="space-y-6" x-data="{ domainType: @js(old('domain_type', $plan->baseDomain() ? 'subdomain' : 'own')), siteType: @js(old('site_type', $first)) }">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $plan->id }}">

            <!-- Step 1: Site Type -->
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center font-bold">1</span>
                    {{ __('Site Type') }}
                </h3>
                <p class="text-xs text-gray-500 mb-4">{{ __('Choose what kind of hosting site you need.') }}</p>
                @php $types = $plan->allowed_site_types ?? ['php','wordpress','static']; @endphp
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    @if(in_array('wordpress', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'wordpress' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="wordpress" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-blue-600" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zM3.009 12c0-.939.152-1.843.43-2.691l2.371 6.498A8.981 8.981 0 013.009 12zm8.991 9a8.95 8.95 0 01-5.191-1.655l2.598-7.543 2.663 7.296a.996.996 0 00.046.108A8.95 8.95 0 0112 21zm.896-13.107c.521-.027.99-.08.99-.08.466-.054.411-.743-.055-.717 0 0-1.401.11-2.304.11-.849 0-2.278-.11-2.278-.11-.466-.026-.521.69-.055.717 0 0 .442.053.909.08l1.35 3.701-1.897 5.691L6.94 8.893c.521-.027.99-.08.99-.08.466-.054.411-.743-.055-.717 0 0-1.401.11-2.304.11-.162 0-.354-.004-.555-.011A9.012 9.012 0 0112 3c2.265 0 4.332.837 5.909 2.218-.038-.002-.073-.009-.113-.009-.849 0-1.451.738-1.451 1.531 0 .71.41 1.313.849 2.024.328.562.714 1.285.714 2.329 0 .723-.277 1.562-.642 2.731l-.841 2.812-3.053-9.085.456.477zm3.014 12.183l2.574-7.436c.481-1.2.642-2.16.642-3.014 0-.31-.02-.597-.057-.864A8.969 8.969 0 0120.991 12a9.01 9.01 0 01-4.091 7.576z"/></svg>
                        <p class="text-sm font-semibold text-gray-800">WordPress</p>
                        <p class="text-[10px] text-gray-400">{{ __('Auto-install') }}</p>
                    </label>
                    @endif
                    @if(in_array('php', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'php' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="php" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-indigo-600" viewBox="0 0 24 24" fill="currentColor"><path d="M12 18.08c-6.63 0-12-2.72-12-6.08s5.37-6.08 12-6.08S24 8.64 24 12s-5.37 6.08-12 6.08zm-1.35-7.52c.76 0 1.26-.15 1.57-.46.3-.3.38-.73.38-1.32 0-.58-.12-.98-.43-1.23-.32-.26-.83-.38-1.55-.38h-.86l-.55 3.39h1.44zm-4.03 4.24h1.75l.47-2.89h1.11c1.16 0 2.04-.26 2.63-.78.59-.52.96-1.28.96-2.28 0-.77-.26-1.38-.78-1.79-.52-.41-1.27-.6-2.26-.6h-3.06l-1.8 8.34zm8.78-4.24c.76 0 1.26-.15 1.57-.46.3-.3.38-.73.38-1.32 0-.58-.12-.98-.43-1.23-.32-.26-.83-.38-1.55-.38h-.86l-.55 3.39h1.44zm-4.03 4.24h1.75l.47-2.89h1.11c1.16 0 2.04-.26 2.63-.78.59-.52.96-1.28.96-2.28 0-.77-.26-1.38-.78-1.79-.52-.41-1.27-.6-2.26-.6h-3.06l-1.8 8.34z"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('PHP Site') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('Laravel, Symfony, etc.') }}</p>
                    </label>
                    @endif
                    @if(in_array('static', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'static' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="static" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-emerald-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('Static HTML') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('HTML/CSS/JS') }}</p>
                    </label>
                    @endif
                    @if(in_array('nodejs', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'nodejs' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="nodejs" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-green-600" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.985c-.275 0-.532-.074-.772-.202l-2.439-1.448c-.365-.203-.182-.277-.072-.314.487-.17.584-.209 1.101-.508.056-.03.127-.019.183.015l1.875 1.115c.074.036.166.036.228 0l7.315-4.237c.074-.036.115-.11.115-.192V7.978c0-.082-.041-.157-.115-.192L12.112 3.55c-.074-.036-.166-.036-.228 0L4.569 7.786c-.074.036-.115.127-.115.192v8.236c0 .065.041.157.115.192l2 1.157c1.085.548 1.757-.095 1.757-.737V8.674c0-.112.089-.2.2-.2h.876c.11 0 .2.088.2.2v8.152c0 1.444-.786 2.273-2.153 2.273-.419 0-.752 0-1.676-.457l-1.916-1.104A1.55 1.55 0 013.1 16.214V7.978c0-.565.301-1.091.772-1.371l7.315-4.237c.462-.254 1.082-.254 1.544 0l7.315 4.237c.471.28.772.806.772 1.371v8.236c0 .565-.301 1.091-.772 1.371l-7.315 4.237c-.228.119-.504.173-.731.173z"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('Node.js') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('Express, Next.js') }}</p>
                    </label>
                    @endif
                    @if(in_array('python', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'python' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="python" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-yellow-500" viewBox="0 0 24 24" fill="currentColor"><path d="M9.585.196c-.655.06-1.284.17-1.84.313C5.656 1.05 5.2 1.974 5.2 3.344v2.062h5.8v.687H3.83c-1.37 0-2.57.826-2.944 2.395-.432 1.8-.451 2.92 0 4.8.334 1.398 1.132 2.395 2.502 2.395H5.2v-2.16c0-1.556 1.346-2.93 2.944-2.93h5.8c1.311 0 2.356-1.08 2.356-2.4V3.344c0-1.283-1.08-2.245-2.356-2.459A16.45 16.45 0 009.585.196zM8.015 1.97a.9.9 0 110 1.8.9.9 0 010-1.8z"/><path d="M18.8 5.406v2.1c0 1.622-1.38 2.988-2.944 2.988h-5.8c-1.29 0-2.356 1.103-2.356 2.4v4.494c0 1.283 1.116 2.036 2.356 2.4 1.485.436 2.91.515 5.8 0 1.217-.342 2.356-1.032 2.356-2.4v-1.8h-5.8V15h8.156c1.37 0 1.88-.957 2.356-2.395.492-1.483.471-2.91 0-4.8-.338-1.358-.984-2.395-2.356-2.395H18.8zm-3.268 11.288a.9.9 0 110 1.8.9.9 0 010-1.8z"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('Python') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('Django, Flask') }}</p>
                    </label>
                    @endif
                    @if(in_array('reverse-proxy', $types))
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'reverse-proxy' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="reverse-proxy" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-purple-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5a17.919 17.919 0 0 1-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('Reverse Proxy') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('Proxy to URL') }}</p>
                    </label>
                    @endif
                    @if($plan->allowsRedirects())
                    <label class="flex flex-col items-center p-4 border rounded-xl cursor-pointer transition text-center" :class="siteType === 'redirect' ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                        <input type="radio" name="site_type" value="redirect" x-model="siteType" class="hidden">
                        <svg class="w-8 h-8 mb-2 text-orange-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        <p class="text-sm font-semibold text-gray-800">{{ __('Redirect') }}</p>
                        <p class="text-[10px] text-gray-400">{{ __('Send a domain to another address') }}</p>
                    </label>
                    @endif
                </div>
            </div>

            <!-- PHP-specific options (shown only for php/wordpress) -->
            <div x-show="siteType === 'php' || siteType === 'wordpress'" class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.43.992a6.759 6.759 0 0 1 0 .255c-.008.378.137.75.43.99l1.004.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                    {{ __('PHP Configuration') }}
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('PHP Version') }}</label>
                        <select name="php_version" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                            @foreach($plan->phpVersions() as $v)
                            <option value="{{ $v }}">PHP {{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="siteType === 'php'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Application Template') }}</label>
                        <select name="vhost_template" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                            @foreach(array_intersect(\App\Support\SiteOptions::get('vhost_templates'), $plan->allowed_vhost_templates ?: \App\Support\SiteOptions::get('vhost_templates')) as $tpl)
                            <option value="{{ $tpl }}">{{ $tpl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Node.js version (shown only for nodejs) -->
            <div x-show="siteType === 'nodejs'" class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281"/></svg>
                    {{ __('Node.js Configuration') }}
                </h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Node.js Version') }}</label>
                    <select name="nodejs_version" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                        @foreach(\App\Support\SiteOptions::get('nodejs_versions') as $v)
                        <option value="{{ $v }}">Node.js {{ $v }} LTS</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Python version (shown only for python) -->
            <div x-show="siteType === 'python'" class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2">{{ __('Python Configuration') }}</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Python Version') }}</label>
                    <select name="python_version" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                        @foreach(\App\Support\SiteOptions::get('python_versions') as $v)
                        <option value="{{ $v }}">Python {{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Application port (Node.js and Python) -->
            <div x-show="siteType === 'nodejs' || siteType === 'python'" class="bg-white shadow-sm rounded-xl border p-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('App Port') }}</label>
                <input type="number" name="app_port" min="1024" max="65535" value="{{ old('app_port') }}" :placeholder="siteType === 'python' ? '8000' : '3000'" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>

            <!-- Reverse Proxy URL -->
            <div x-show="siteType === 'redirect'" class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-3">{{ __('Redirect to') }}</h3>
                <input type="url" name="redirect_url" value="{{ old('redirect_url') }}" :required="siteType === 'redirect'" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" placeholder="https://shop.example.com/">
                <p class="text-xs text-gray-500 mt-2">{{ __('Everyone who opens the domain above is sent to this address. The domain must point to your server.') }}</p>
            </div>
            <div x-show="siteType === 'reverse-proxy'" class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2">{{ __('Reverse Proxy Configuration') }}</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Proxy URL') }}</label>
                    <input type="url" name="reverse_proxy_url" value="{{ old('reverse_proxy_url') }}" :required="siteType === 'reverse-proxy'" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" placeholder="http://127.0.0.1:3000">
                </div>
            </div>

            <!-- Step 2: Domain -->
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center font-bold">2</span>
                    {{ __('Domain Configuration') }}
                </h3>
                <div class="flex gap-3 mb-3">
                    @if($plan->baseDomain())
                    <label class="flex items-center gap-2 cursor-pointer px-4 py-2 border rounded-lg transition text-sm" :class="domainType === 'subdomain' ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-500'">
                        <input type="radio" name="domain_type" value="subdomain" x-model="domainType" class="hidden"> {{ __('Free Subdomain') }}
                    </label>
                    @endif
                    <label class="flex items-center gap-2 cursor-pointer px-4 py-2 border rounded-lg transition text-sm" :class="domainType === 'own' ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-500'">
                        <input type="radio" name="domain_type" value="own" x-model="domainType" class="hidden"> {{ __('My own domain') }}
                    </label>
                </div>
                <div x-show="domainType === 'subdomain'" class="flex items-center">
                    <input type="text" name="subdomain" value="{{ old('subdomain') }}" class="block w-full rounded-l-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="mysite" pattern="[a-z0-9\-]+">
                    <span class="inline-flex items-center px-4 py-2.5 bg-gray-100 border border-l-0 border-gray-300 rounded-r-md text-sm text-gray-600 font-medium">.{{ $plan->baseDomain() }}</span>
                </div>
                <div x-show="domainType === 'own'">
                    <input type="text" name="domain" value="{{ old('domain') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="example.com">
                </div>
            </div>

            <!-- Step 3: Account Credentials -->
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center font-bold">3</span>
                    {{ __('Hosting Account Credentials') }}
                </h3>
                <p class="text-xs text-gray-500 mb-4">{{ __('Choose a username and password for SSH/FTP access.') }}</p>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Username') }}</label>
                        <input type="text" name="site_user" value="{{ old('site_user') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" placeholder="johndoe" required pattern="[a-z0-9]+" title="{{ __('Lowercase letters and numbers only') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Password') }}</label>
                        <input type="password" autocomplete="new-password" name="site_password" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" placeholder="{{ __('Min. 8 characters') }}" required minlength="8">
                    </div>
                </div>
            </div>

            <!-- Step 4: Billing Details -->
            @if(!auth()->user()->phone || !auth()->user()->address)
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center font-bold">4</span>
                    {{ __('Billing Details') }}
                </h3>
                <p class="text-xs text-gray-500 mb-4">{{ __('Saved to your account for future orders.') }}</p>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('First Name') }}</label><input type="text" name="first_name" value="{{ old('first_name', auth()->user()->first_name) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm bg-gray-50" readonly></div>
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Last Name') }}</label><input type="text" name="last_name" value="{{ old('last_name', auth()->user()->last_name) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm bg-gray-50" readonly></div>
                    </div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Company (optional)') }}</label><input type="text" name="company" value="{{ old('company', auth()->user()->company) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Email') }}</label><input type="email" value="{{ auth()->user()->email }}" class="block w-full rounded-md border-gray-300 shadow-sm text-sm bg-gray-50" readonly></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Phone Number') }}</label><input type="tel" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" placeholder="+351 912 345 678" required></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Street Address') }}</label><input type="text" name="address" value="{{ old('address', auth()->user()->address) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" required></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('City') }}</label><input type="text" name="city" value="{{ old('city', auth()->user()->city) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" required></div>
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('State / Region') }}</label><input type="text" name="state" value="{{ old('state', auth()->user()->state) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('ZIP Code') }}</label><input type="text" name="zip" value="{{ old('zip', auth()->user()->zip) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" required></div>
                        <div><label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Country') }}</label>
                            <select name="country" class="block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" required>
                @include('partials.country-options', ['selected' => old('country', auth()->user()->country)])
            </select>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2">
                    <span class="w-6 h-6 bg-green-600 text-white rounded-full text-xs flex items-center justify-center font-bold"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg></span>
                    {{ __('Billing Details') }}
                </h3>
                <div class="text-sm text-gray-600 space-y-1">
                    <p class="font-medium text-gray-800">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}@if(auth()->user()->company) — {{ auth()->user()->company }}@endif</p>
                    <p>{{ auth()->user()->email }} · {{ auth()->user()->phone }}</p>
                    <p>{{ auth()->user()->address }}, {{ auth()->user()->city }} {{ auth()->user()->zip }}, {{ auth()->user()->country }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="text-blue-600 hover:text-blue-800 text-xs mt-2 inline-block">{{ __('Edit billing details →') }}</a>
            </div>
            @endif

            <!-- Payment -->
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center font-bold">5</span>
                    {{ __('Payment Method') }}
                </h3>
                @if($plan->is_free || $plan->price_monthly <= 0)
                    <p class="text-sm text-green-800 font-medium bg-green-50 border border-green-200 rounded-lg p-4">{{ __('No payment required') }}</p>
                @else
                    <p class="text-sm text-gray-700">{{ __('You receive an invoice every month and pay it in your client area.') }}</p>
                    @if($ways = \App\Support\Gateways::names())
                        <p class="text-sm text-gray-500 mt-2">{{ implode(' · ', $ways) }}</p>
                    @endif
                @endif
            </div>

            @php($legal = array_filter(['Terms of Service' => \App\Models\Setting::get('terms_url'), 'Privacy Policy' => \App\Models\Setting::get('privacy_url')]))
            @if($legal)
            <!-- TOS -->
            <div class="bg-white shadow-sm rounded-xl border p-6">
                <label class="flex items-center gap-3"><input type="checkbox" name="agree_tos" value="1" required class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"><span class="text-sm text-gray-700">{{ __('I agree to the') }}
                    @foreach($legal as $label => $link)<a href="{{ $link }}" target="_blank" rel="noopener" class="text-blue-600 underline">{{ __($label) }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach</span></label>
            </div>
            @endif

            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3.5 rounded-xl transition font-semibold text-lg">
                @if($plan->is_free) {{ __('Start Free Trial') }} @else {{ __('Complete Order') }} — {{ \App\Models\Setting::money($plan->price_monthly, 2) }}{{ __('/mo') }} @endif
            </button>
        </form>
    </div></div>
</x-app-layout>
