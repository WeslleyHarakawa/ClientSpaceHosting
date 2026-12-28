<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Premium Web Hosting powered by CloudPanel. Choose your plan and get online in minutes.">
    <title>{{ \App\Support\Brand::title(__('ClientSpace - Premium Web Hosting')) }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); }
        .glow { box-shadow: 0 0 60px rgba(59, 130, 246, 0.15); }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .popular-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); }
    </style>
    @include('partials.theme-head', ['cdn' => true])
</head>
<body class="cs-dark-native gradient-bg min-h-screen text-white">
    @includeIf('local.top')

    <!-- Navbar -->
    <nav class="max-w-7xl mx-auto px-6 py-6 flex justify-between items-center" style="flex-wrap:wrap;gap:12px">
        <div>
            @include('partials.logo', ['width' => 200])
        </div>
        <div class="flex items-center gap-4" style="flex-wrap:wrap;gap:8px">
            @include('partials.language')
            @include('partials.theme-toggle')
            <a href="/login" class="text-sm text-gray-300 hover:text-white transition px-4 py-2">{{ __('Log In') }}</a>
            <a href="/register" class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition">{{ __('Create Account') }}</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="max-w-4xl mx-auto text-center px-6 pt-16 pb-12">
        <div class="inline-block px-4 py-1.5 bg-blue-950 border border-blue-800 rounded-full text-xs text-blue-300 font-medium mb-6">
            {{ __('⚡ Powered by CloudPanel & Nginx') }}
        </div>
        <h2 class="text-5xl md:text-6xl font-black leading-tight mb-6">
            {{ __('Fast, Reliable') }}<br>
            <span class="bg-gradient-to-r from-blue-400 to-cyan-400 bg-clip-text text-transparent">{{ __('Web Hosting') }}</span>
        </h2>
        <p class="text-lg text-gray-400 max-w-2xl mx-auto mb-10">
            {{ __('Get your website online in minutes. Choose a plan, pick your domain and your site is created for you, with free SSL.') }}
        </p>
        <a href="#plans" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3.5 rounded-lg font-semibold text-lg transition inline-block">
            {{ __('View Plans & Pricing ↓') }}
        </a>
    </section>

    <!-- Stats Bar -->
    <section class="max-w-4xl mx-auto grid grid-cols-3 gap-4 px-6 mb-20">
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5 text-center">
            <p class="text-3xl font-black text-white">SSD</p>
            <p class="text-xs text-gray-400 mt-1">{{ __('Fast Storage') }}</p>
        </div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5 text-center">
            <p class="text-3xl font-black text-white">{{ __('Free') }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ __('SSL Certificates') }}</p>
        </div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5 text-center">
            <p class="text-3xl font-black text-white">24/7</p>
            <p class="text-xs text-gray-400 mt-1">{{ __('Self-Service Panel') }}</p>
        </div>
    </section>

    <!-- Pricing Section -->
    <section id="plans" class="max-w-6xl mx-auto px-6 pb-24">
        <h3 class="text-3xl font-black text-center mb-3">{{ __('Choose Your Plan') }}</h3>
        <p class="text-gray-400 text-center mb-12">{{ __('Start for free, upgrade anytime. No credit card required.') }}</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

            @foreach($plans as $plan)
            <div class="relative card-hover bg-gray-900 border {{ $loop->index == 1 ? 'border-blue-500 glow' : 'border-gray-800' }} rounded-2xl p-8 flex flex-col">
                @if($loop->index == 1)
                <div class="popular-badge"><span class="bg-blue-600 text-white text-xs font-bold px-4 py-1.5 rounded-full">{{ __('MOST POPULAR') }}</span></div>
                @endif
                
                @if($plan->is_free)
                <span class="inline-block w-fit px-3 py-1 bg-green-900/50 text-green-400 text-xs font-bold rounded-full mb-4">{{ __('FREE TRIAL') }}</span>
                @endif

                <h4 class="text-xl font-bold text-white">{{ $plan->name }}</h4>
                <p class="text-sm text-gray-400 mt-2 mb-6">{{ $plan->description }}</p>

                <div class="mb-6">
                    <span class="text-4xl font-black text-white">{{ \App\Models\Setting::money($plan->price_monthly, 0) }}</span>
                    <span class="text-gray-400 text-sm">{{ __('/mo') }}</span>
                </div>

                <ul class="space-y-3 mb-8 flex-1">
                    <li class="flex items-center gap-2 text-sm text-gray-300"><span class="text-green-400">✓</span> {{ __('Free SSL Certificate') }}</li>
                    <li class="flex items-center gap-2 text-sm text-gray-300"><span class="text-green-400">✓</span> {{ $plan->cp_vhost_template }} {{ __('Ready') }}</li>
                    <li class="flex items-center gap-2 text-sm text-gray-300"><span class="text-green-400">✓</span> {{ __('Self-Service Client Area') }}</li>
                    @if(!$plan->is_free)
                    <li class="flex items-center gap-2 text-sm text-gray-300"><span class="text-green-400">✓</span> {{ __('Priority Support') }}</li>
                    @endif
                </ul>

                <a href="/register?plan={{ $plan->id }}" class="{{ $loop->index == 1 ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-800 hover:bg-gray-700' }} text-white text-center px-6 py-3 rounded-xl font-semibold transition block">
                    {{ $plan->is_free ? __('Start Free Trial') : __('Get Started') }}
                </a>
            </div>
            @endforeach

        </div>
    </section>

    <!-- Footer -->
    @include('partials.credits')

</body>
</html>
