<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\Brand::title(__('SuperAdmin - ClientSpace Portal')) }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>/* search on top; page size, totals and pages on one bar below the table */$.extend($.fn.dataTable.defaults, { dom: 'frt<"cs-foot"lip>' });</script>
    <script>
        jQuery.extend(true, jQuery.fn.dataTable.defaults, { language: {
            info: @json(__('Showing _START_ to _END_ of _TOTAL_')),
            infoEmpty: @json(__('No records found')),
            emptyTable: @json(__('No records found')),
            zeroRecords: @json(__('No records found')),
            paginate: { previous: @json(__('Previous')), next: @json(__('Next')) }
        } });
    </script>

    <!-- Flatpickr (Date Picker) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <!-- Choices.js (Searchable Select) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@11/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/choices.js@11/public/assets/scripts/choices.min.js"></script>

    <style>
        body{font-family:'Inter',sans-serif;}
        [x-cloak] { display: none !important; }

        /* Choices.js Dark Theme */
        .choices__inner {
            background-color: #030712 !important;
            border: 1px solid #1f2937 !important;
            border-radius: 0.75rem !important;
            color: #d1d5db !important;
            padding: 0.5rem 0.75rem !important;
            min-height: 44px !important;
        }
        .choices__list--dropdown {
            background-color: #111827 !important;
            border: 1px solid #1f2937 !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
        }
        .choices__list--dropdown .choices__item--selectable.is-highlighted {
            background-color: #1f2937 !important;
            color: white !important;
        }
        .choices__input {
            background-color: transparent !important;
            color: white !important;
            font-size: 0.875rem !important;
        }
        
        /* option boxes are blue only while ticked */
        label.cs-chip:has(input:checked) { border-color: #3b82f6; background: rgba(30, 58, 138, .2); color: #60a5fa; }
        /* DataTables Dark Theme Overrides */
        .dataTables_wrapper .dataTables_length select {
            background-color: #030712 !important;
            border: 1px solid #1f2937 !important;
            color: #d1d5db !important;
            border-radius: 0.75rem !important;
            padding: 0.5rem 1rem !important;
            outline: none !important;
        }
        .dataTables_wrapper .cs-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem 1.5rem; margin-top: 1rem; }
        .dataTables_wrapper .cs-foot .dataTables_length,
        .dataTables_wrapper .cs-foot .dataTables_info,
        .dataTables_wrapper .cs-foot .dataTables_paginate { float: none !important; clear: none !important; margin: 0 !important; padding: 0 !important; }
        .dataTables_wrapper .cs-foot .dataTables_paginate { margin-left: auto !important; }
        .dataTables_wrapper .dataTables_filter {
            float: none !important;
            clear: both !important;
            text-align: left !important;
            width: 100% !important;
            margin-bottom: 1.5rem !important;
            display: block !important;
        }
        .dataTables_wrapper .dataTables_filter label {
            width: 100% !important;
            display: block !important;
            color: transparent !important;
            font-size: 0 !important;
        }
        .dataTables_wrapper .dataTables_filter input {
            width: 100% !important;
            margin-left: 0 !important;
            background-color: #030712 !important;
            border: 2px solid #374151 !important;
            color: white !important;
            border-radius: 0.75rem !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            outline: none !important;
            transition: all 0.2s ease-in-out !important;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important;
        }
        .dataTables_wrapper .dataTables_info { color: #9ca3af !important; font-size: 0.75rem !important; margin-top: 1.5rem !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background: #111827 !important;
            border: 1px solid #1f2937 !important;
            color: #9ca3af !important;
            border-radius: 0.5rem !important;
            margin: 0 0.125rem !important;
            font-size: 0.75rem !important;
            font-weight: 700 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #1f2937 !important;
            color: white !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: white !important;
        }
        table.dataTable { width: 100% !important; }
        table.dataTable thead th {
            border-bottom: 1px solid #1f2937 !important;
            color: #9ca3af !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            font-size: 0.75rem !important;
        }
        table.dataTable td { border-bottom: 1px solid #111827 !important; }
        table.dataTable.no-footer { border-bottom: 1px solid #1f2937 !important; }

        /* what is wider than the screen scrolls inside its own box, never the whole page */
        .cs-main { min-width: 0; }
        .cs-main .dataTables_wrapper, .cs-main .dt-container { overflow-x: auto; }

        /* small laptops: tighter tables, so the action buttons fit */
        @media (min-width: 1024px) and (max-width: 1439px) {
            .cs-main > header + div { padding-left: 24px; padding-right: 24px; }
            .cs-main table.dataTable th, .cs-main table.dataTable td { padding-left: 6px !important; padding-right: 6px !important; }
            .cs-main table.dataTable thead th { letter-spacing: 0 !important; }
            .cs-main table.dataTable td:last-child .flex { gap: 4px; }
        }

        /* phone and tablet: the menu slides in from the left */
        .cs-burger, .cs-shade { display: none; }
        @media (max-width: 1023px) {
            .cs-side { max-width: 85vw; transform: translateX(-100%); visibility: hidden; transition: transform .2s ease-out, visibility .2s; }
            .cs-side.cs-open { transform: none; visibility: visible; }
            .cs-shade.cs-open { display: block; position: fixed; inset: 0; z-index: 45; background: rgb(0 0 0 / .6); }
            .cs-main { margin-left: 0 !important; min-width: 0; max-width: 100%; }
            .cs-burger { display: flex; align-items: center; justify-content: center; flex: none; width: 44px; height: 44px; margin: 0 8px 0 -8px; font-size: 20px; }
        }
        @media (max-width: 640px) {
            .cs-main > header { padding-left: 16px; padding-right: 16px; }
            .cs-main > header > div { margin-right: 10px; gap: 10px; }
            .cs-main > header > div:last-child { margin-right: 0; }
            .cs-main .grid > *, .cs-main .flex > * { min-width: 0; }
            .cs-main { overflow-wrap: anywhere; }
            .cs-main table { overflow-wrap: normal; }
        }
    </style>
    @include('partials.theme-head', ['cdn' => true])
</head>
<body class="cs-dark-native bg-gray-950 text-gray-200">
    @includeIf('local.top')
<div class="flex min-h-screen" x-data="{ side: false }" @keydown.escape.window="side = false">
    <div class="cs-shade" :class="side && 'cs-open'" @click="side = false"></div>
    <!-- Sidebar -->
    <aside id="side" :class="side && 'cs-open'" class="cs-side w-64 bg-gray-900 border-r border-gray-800 flex flex-col justify-between fixed h-full z-50 shadow-2xl">
        <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar">
            <div class="px-6 py-8 border-b border-gray-800/50 mb-4 bg-gray-900/50 backdrop-blur-sm sticky top-0 z-10">
                @include('partials.logo', ['width' => 200])
                <div class="w-[200px] mt-3 flex items-center justify-between text-[11px] whitespace-nowrap">
                    @if(\App\Support\License::pro())
                    <a href="{{ route('admin.settings.license') }}" class="font-bold bg-blue-600 text-white rounded px-2">PRO</a>
                    @else
                    <a href="{{ route('admin.settings.license') }}" class="font-semibold text-gray-400 hover:text-blue-400 transition">Community Edition</a>
                    @endif
                    <a href="{{ route('admin.settings.updates') }}" class="text-gray-500 hover:text-blue-400 transition">version {{ \App\Support\Updates::current() }}</a>
                </div>
            </div>
            
            <nav class="px-4 space-y-2" x-data="{ menu: '{{ collect(['servers', 'plans', 'subscriptions', 'invoices', 'clients', 'settings'])->first(fn ($g) => request()->routeIs('admin.'.$g.'.*') || ($g === 'plans' && request()->routeIs('admin.services.*'))) }}' }">
                <!-- Dashboard -->
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                    <i class="fa-solid fa-gauge-high w-5 text-center {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-blue-400' }}"></i>
                    {{ __('Dashboard') }}
                </a>

                <!-- Servers -->
                <div>
                    <button @click="menu = menu === 'servers' ? '' : 'servers'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.servers.*') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-server w-5 text-center text-blue-400"></i>
                            {{ __('Servers') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'servers' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'servers'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.servers.index') }}" class="block px-4 py-2 text-xs font-bold rounded-lg transition {{ request()->routeIs('admin.servers.index') ? 'text-blue-400' : 'text-gray-500 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST SERVERS') }}</a>
                        <a href="{{ route('admin.servers.create') }}" class="block px-4 py-2 text-xs font-bold rounded-lg transition {{ request()->routeIs('admin.servers.create') ? 'text-blue-400' : 'text-gray-500 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD SERVER') }}@if(! \App\Support\License::opens('admin.pro.servers.create') && \App\Models\Server::exists()) <span class="text-[9px] bg-blue-600 text-white rounded px-1">PRO</span>@endif</a>
                    </div>
                </div>

                <!-- Hosting Plans -->
                <div>
                    <button @click="menu = menu === 'plans' ? '' : 'plans'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.plans.*', 'admin.services.*') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-box-open w-5 text-center text-blue-400"></i>
                            {{ __('Plans & Services') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'plans' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'plans'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.plans.index') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.plans.index') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST PLANS') }}</a>
                        <a href="{{ route('admin.plans.create') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.plans.create') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD PLAN') }}</a>
                        @if(\App\Support\License::opens('admin.services.index'))
                        <a href="{{ route('admin.services.index') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.services.index') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST SERVICES') }}</a>
                        <a href="{{ route('admin.services.create') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.services.create') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD SERVICE') }}</a>
                        @else
                        <a href="{{ route('admin.settings.license') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition text-gray-500 hover:text-white hover:bg-gray-800/30">{{ __('SERVICES') }} <span class="text-[9px] bg-blue-600 text-white rounded px-1">PRO</span></a>
                        @endif
                    </div>
                </div>

                <!-- Subscriptions -->
                <div>
                    <button @click="menu = menu === 'subscriptions' ? '' : 'subscriptions'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.subscriptions.*') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-cloud w-5 text-center text-blue-400"></i>
                            {{ __('Subscriptions') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'subscriptions' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'subscriptions'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.subscriptions.index') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.subscriptions.index') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST SUBSCRIPTIONS') }}</a>
                        <a href="{{ route('admin.subscriptions.create') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.subscriptions.create') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD SUBSCRIPTION') }}</a>
                        <a href="{{ route('admin.subscriptions.sync') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.subscriptions.sync') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ORPHAN HOSTS') }}</a>
                    </div>
                </div>

                <!-- Clients -->
                <div>
                    <button @click="menu = menu === 'invoices' ? '' : 'invoices'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.invoices.*') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-file-invoice w-5 text-center text-blue-400"></i>
                            {{ __('Invoices') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'invoices' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'invoices'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.invoices.index') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.invoices.index') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST INVOICES') }}</a>
                        <a href="{{ route('admin.invoices.create') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.invoices.create') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD INVOICE') }}</a>
                    </div>
                </div>

                <div>
                    <button @click="menu = menu === 'clients' ? '' : 'clients'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.clients.*') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-users w-5 text-center text-blue-400"></i>
                            {{ __('Clients') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'clients' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'clients'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.clients.index') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.clients.index') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LIST CLIENTS') }}</a>
                        <a href="{{ route('admin.clients.create') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.clients.create') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('ADD CLIENT') }}</a>
                    </div>
                </div>

                <div>
                    <button @click="menu = menu === 'settings' ? '' : 'settings'" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.settings.index') ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-gears w-5 text-center text-blue-400"></i>
                            {{ __('Settings') }}
                        </div>
                        <svg class="w-3 h-3 transition-transform duration-200" :class="menu === 'settings' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <div x-show="menu === 'settings'" x-cloak x-transition class="mt-1 ml-4 border-l border-gray-800 pl-2 space-y-1">
                        <a href="{{ route('admin.settings.general') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.general') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('GENERAL') }}</a>
                        <a href="{{ route('admin.settings.smtp') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.smtp') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">SMTP</a>
                        <a href="{{ route('admin.settings.automation') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.automation') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('BILLING & E-MAILS') }}</a>
                        <a href="{{ route('admin.settings.cloudflare') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.cloudflare') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">CLOUDFLARE</a>
                        <a href="{{ route('admin.settings.payments') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.payments') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('PAYMENT GATEWAYS') }}</a>
                        <a href="{{ \App\Support\License::opens('admin.pro.brand') ? route('admin.pro.brand') : route('admin.settings.license') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.pro.brand') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('WHITE LABEL') }}@unless(\App\Support\License::opens('admin.pro.brand')) <span class="text-[9px] bg-blue-600 text-white rounded px-1">PRO</span>@endunless</a>
                        <a href="{{ route('admin.settings.license') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.license') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('LICENCE') }}</a>
                        <a href="{{ route('admin.settings.updates') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.updates') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('UPDATES') }}</a>
                        <a href="{{ route('admin.settings.templates') }}" class="block px-4 py-2 text-[11px] font-bold rounded-lg transition {{ request()->routeIs('admin.settings.templates') ? 'text-blue-400 bg-blue-500/5' : 'text-gray-400 hover:text-white hover:bg-gray-800/30' }}">{{ __('PAGES TEMPLATES') }}</a>
                    </div>
                </div>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="cs-main flex-1 ml-64 min-h-screen" style="display:flex;flex-direction:column">
        <!-- Top Nav -->
        <header class="h-20 px-10 flex items-center justify-between sticky top-0 z-40 bg-gray-950/80 backdrop-blur-md border-b border-gray-900/50">
            <button type="button" class="cs-burger text-gray-300" @click="side = true" aria-label="{{ __('Menu') }}" aria-controls="side"><i class="fa-solid fa-bars"></i></button>
            <div class="flex-1 min-w-0 max-w-2xl mr-8" x-data="globalSearchBar()" @click.outside="open = false" @keydown.escape.window="open = false">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-gray-600 text-sm"></i>
                    </div>
                    <input type="text" x-model="q" @input.debounce.300ms="search()" @focus="if (groups.length) open = true"
                           placeholder="{{ __('Search clients, subscriptions, servers, plans...') }}"
                           class="w-full bg-gray-900/70 border border-gray-800 text-white rounded-xl pl-11 pr-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-600 focus:border-blue-600 transition placeholder-gray-600">
                    <div x-show="open" x-cloak class="absolute z-50 mt-2 w-full bg-gray-900 border border-gray-700 rounded-xl shadow-2xl overflow-hidden">
                        <div class="max-h-96 overflow-y-auto">
                            <template x-for="group in groups" :key="group.type">
                                <div>
                                    <div class="px-4 pt-3 pb-1 text-[10px] font-black text-gray-500 uppercase tracking-widest flex items-center gap-2">
                                        <i :class="'fa-solid ' + group.icon" class="text-[9px]"></i>
                                        <span x-text="group.type"></span>
                                    </div>
                                    <template x-for="item in group.items" :key="item.url">
                                        <a :href="item.url" class="block px-4 py-2 hover:bg-gray-800 transition">
                                            <div class="text-sm text-white" x-text="item.label"></div>
                                            <div class="text-xs text-gray-500" x-text="item.sub"></div>
                                        </a>
                                    </template>
                                </div>
                            </template>
                            <div x-show="!loading && groups.length === 0 && q.trim().length >= 2" class="px-4 py-4 text-sm text-gray-500">{{ __('No results for "') }}<span x-text="q"></span>"</div>
                            <div x-show="loading" class="px-4 py-4 text-sm text-gray-500">{{ __('Searching...') }}</div>
                        </div>
                    </div>
                </div>
                <script>
                    function globalSearchBar() {
                        return {
                            q: '',
                            open: false,
                            loading: false,
                            groups: [],
                            search() {
                                var q = this.q.trim();
                                if (q.length < 2) { this.groups = []; this.open = false; return; }
                                this.loading = true;
                                this.open = true;
                                var self = this;
                                fetch('{{ route('admin.search') }}?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                                    .then(function (r) { return r.json(); })
                                    .then(function (json) { self.groups = (json && json.groups) || []; })
                                    .catch(function () { self.groups = []; })
                                    .then(function () { self.loading = false; });
                            }
                        };
                    }
                </script>
            </div>
            
            <div class="flex items-center gap-6" x-data="{ open: false }">
                @include('partials.language')
                @include('partials.theme-toggle')
                <div class="relative">
                    <button @click="open = !open" @click.away="open = false" class="flex items-center gap-3 p-1.5 pr-4 rounded-full bg-gray-900 border border-gray-800 hover:border-blue-500/50 transition shadow-sm group">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center text-[10px] font-black text-white shadow-lg group-hover:scale-105 transition-transform">SA</div>
                        <div class="text-left hidden md:block">
                            <p class="text-xs font-bold text-white leading-none">{{ auth()->user()->name ?? 'Admin' }}</p>
                            <p class="text-[9px] text-gray-500 uppercase tracking-widest mt-1">{{ __('Super Admin') }}</p>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[10px] text-gray-600 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <!-- Dropdown -->
                    <div x-show="open" 
                         x-cloak 
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         class="absolute right-0 mt-3 w-64 py-3 bg-gray-900 border border-gray-800 rounded-2xl shadow-2xl z-50 ring-1 ring-black ring-opacity-5">
                        <div class="px-4 py-2 border-b border-gray-800 mb-2">
                            <p class="text-xs font-bold text-white">{{ auth()->user()->name ?? 'Admin' }}</p>
                            <p class="text-[10px] text-gray-500">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="px-4 pb-3 mb-2 border-b border-gray-800">
                            <p class="flex items-center justify-between gap-2 text-xs font-bold text-white">
                                {{ \App\Support\License::pro() ? 'ClientSpace Pro' : 'Community Edition' }}
                                <span class="text-[9px] rounded px-1.5 py-0.5 {{ \App\Support\License::pro() ? 'bg-blue-600 text-white' : 'bg-gray-800 text-gray-400' }}">{{ \App\Support\License::pro() ? 'PRO' : 'FREE' }}</span>
                            </p>
                            <p class="text-[11px] text-gray-500 mt-1">{{ \App\Support\License::summary() }}</p>
                            @if(! \App\Support\License::pro())
                            <a href="{{ route('admin.settings.license') }}" class="block text-center text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-3 py-2 mt-3">{{ __('Subscribe to Pro') }}</a>
                            @endif
                        </div>
                        @if(\App\Support\License::pro())
                        <a href="{{ route('admin.settings.license') }}" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-400 hover:text-white hover:bg-gray-800 transition">
                            <i class="fa-solid fa-credit-card text-xs"></i> {{ __('Billing and licence') }}
                        </a>
                        @endif
                        <a href="{{ route('admin.settings.general') }}" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-400 hover:text-white hover:bg-gray-800 transition">
                            <i class="fa-solid fa-user-gear text-xs"></i> {{ __('Account Settings') }}
                        </a>
                        <div class="h-px bg-gray-800 my-2"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="w-full flex items-center gap-3 px-4 py-2 text-sm text-rose-400 hover:text-white hover:bg-rose-600/20 transition text-left font-semibold">
                                <i class="fa-solid fa-power-off text-xs"></i> {{ __('Log Out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="w-full p-4 sm:p-10">
            <div class="mb-10 flex flex-wrap gap-4 items-center justify-between">
                <div class="flex flex-col items-start gap-1">
                    <h2 class="text-3xl sm:text-4xl font-black text-white tracking-tight">@yield('header')</h2>
                    <div class="h-1.5 w-12 bg-blue-600 rounded-full mt-2"></div>
                </div>
                @yield('header_actions')
            </div>
            
            @if(session('success'))
                <div class="mb-8 p-5 text-emerald-300 bg-emerald-900/20 border border-emerald-800/50 rounded-2xl text-sm flex items-center gap-3 shadow-sm animate-pulse">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span class="font-medium font-bold uppercase tracking-wide">{!! \App\Support\Letter::flash(session('success')) !!}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-8 p-5 text-rose-300 bg-rose-900/20 border border-rose-800/50 rounded-2xl text-sm flex items-center gap-3 shadow-sm animate-pulse">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <span class="font-medium font-bold uppercase tracking-wide">{!! \App\Support\Letter::flash(session('error')) !!}</span>
                </div>
            @endif

            @yield('content')
        </div>
            <div style="margin-top:auto">@include('partials.credits', ['admin' => true])</div>
    </main>
</div>
    @stack('scripts')
    @includeIf('local.bottom')
    @include('partials.forms-kit')
</body>
</html>
