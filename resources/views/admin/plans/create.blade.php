@extends('layouts.admin')
@section('header', isset($plan) ? __('Edit Plan').': '.$plan->name : __('Create Plan'))
@section('content')
@if($errors->any())
    <div class="mb-6 p-4 text-red-300 bg-red-900/30 border border-red-800 rounded-lg text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
@endif
<form action="{{ isset($plan) ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" method="POST" class="max-w-3xl space-y-6">
    @csrf
    @if(isset($plan)) @method('PUT') @endif

    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Plan Name *') }}</label>
        <input type="text" name="name" value="{{ old('name', $plan->name ?? '') }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
    </div>
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('Description') }}</label>
        <textarea name="description" rows="3" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">{{ old('description', $plan->description ?? '') }}</textarea>
    </div>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Price Monthly') }} ({{ \App\Models\Setting::currencySymbol() }})</label>
            <input type="number" step="0.01" name="price_monthly" value="{{ old('price_monthly', $plan->price_monthly ?? 0) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Price Yearly') }} ({{ \App\Models\Setting::currencySymbol() }})</label>
            <input type="number" step="0.01" name="price_yearly" value="{{ old('price_yearly', $plan->price_yearly ?? 0) }}" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
    </div>

    @include('partials.plan-server', ['plan' => null])

    <!-- Limits: one price per client for everything the plan holds -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Sites (domains) included') }}</label>
            <input type="number" name="max_sites" min="0" step="1" value="{{ old('max_sites', isset($plan) ? $plan->max_sites : 1) }}" placeholder="∞" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-sm text-gray-400 mb-1">{{ __('Redirects included') }}</label>
            <input type="number" name="max_redirects" min="0" step="1" value="{{ old('max_redirects', isset($plan) ? $plan->max_redirects : 1) }}" placeholder="∞" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        </div>
    </div>
    <p class="text-xs text-gray-500 -mt-4">{{ __('Per client. Leave empty for unlimited; 0 means none. The client pays the plan once, not per domain.') }}</p>
    <div>
        @if(\App\Support\Disk::$plans)
        <label for="disk_gb" class="block text-sm text-gray-400 mb-1">{{ __('Disk space (GB)') }}</label>
        <input type="number" id="disk_gb" name="disk_gb" min="1" step="1" value="{{ old('disk_gb') }}" placeholder="∞" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm">
        <p class="text-xs text-gray-500 mt-1">{{ __('For all the sites of a client on this plan together, files and databases. Leave empty for unlimited. The client is warned at 80% and at 100%, and cannot add sites when it is full; nothing is deleted.') }}</p>
        @else
        @include('partials.disk-needs-pro')
        @endif
    </div>

    <!-- CloudPanel Vhost Template Dropdown -->
    <div>
        <label class="block text-sm text-gray-400 mb-1">{{ __('CloudPanel Vhost Template *') }}</label>
        <select name="cp_vhost_template" class="w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-4 py-2.5 text-sm" required>
            <option value="WordPress" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'WordPress' ? 'selected' : '' }}>WordPress</option>
            <option value="Generic" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'Generic' ? 'selected' : '' }}>{{ __('PHP Site (Generic)') }}</option>
            <option value="NodeJS" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'NodeJS' ? 'selected' : '' }}>{{ __('Node.js Site') }}</option>
            <option value="Static" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'Static' ? 'selected' : '' }}>{{ __('Static HTML Site') }}</option>
            <option value="Python" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'Python' ? 'selected' : '' }}>{{ __('Python Site') }}</option>
            <option value="ReverseProxy" {{ old('cp_vhost_template', $plan->cp_vhost_template ?? '') === 'ReverseProxy' ? 'selected' : '' }}>{{ __('Reverse Proxy') }}</option>
        </select>
    </div>

    <!-- Allowed Site Types (multi-select checkboxes) -->
    <div>
        <label class="block text-sm text-gray-400 mb-2">{{ __('Allowed Site Types') }}</label>
        <p class="text-xs text-gray-500 mb-3">{{ __('Select which hosting types clients can choose when ordering this plan.') }}</p>
        @php $currentTypes = old('allowed_site_types', isset($plan) ? ($plan->allowed_site_types ?? []) : ['php','wordpress','static']); @endphp
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            @foreach([
                'php' => ['PHP Site', 'Supports all PHP frameworks and CMS'],
                'wordpress' => ['WordPress', 'One-click WordPress installation'],
                'static' => ['Static HTML', 'Pure HTML/CSS/JS sites'],
                'nodejs' => ['Node.js', 'Express, Next.js, and more'],
                'python' => ['Python', 'Django, Flask, FastAPI'],
                'reverse-proxy' => ['Reverse Proxy', 'Proxy to external services'],
                'redirect' => ['Redirect', 'Send a domain to another address'],
            ] as $type => $info)
            <label class="flex items-start gap-3 p-3 rounded-lg border transition cursor-pointer cs-chip border-gray-700 bg-gray-800/50 hover:border-gray-600">
                <input type="checkbox" name="allowed_site_types[]" value="{{ $type }}" {{ in_array($type, $currentTypes) ? 'checked' : '' }} class="rounded border-gray-600 text-blue-600 mt-0.5">
                <div>
                    <p class="text-sm font-medium text-white">{{ __($info[0]) }}</p>
                    <p class="text-xs text-gray-500">{{ __($info[1]) }}</p>
                </div>
            </label>
            @endforeach
        </div>
    </div>

    <!-- Allowed PHP Versions -->
    <div>
        <label class="block text-sm text-gray-400 mb-2">{{ __('Allowed PHP Versions') }}</label>
        <p class="text-xs text-gray-500 mb-3">{{ __('Select PHP versions available for PHP-based sites.') }}</p>
        @php $currentPhp = old('allowed_php_versions', isset($plan) ? ($plan->allowed_php_versions ?? []) : ['8.4','8.3','8.2','8.1']); @endphp
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Support\SiteOptions::get('php_versions') as $v)
            <label class="flex items-center gap-2 px-3 py-2 rounded-lg border text-sm cursor-pointer cs-chip border-gray-700 bg-gray-800/50 text-gray-400 hover:border-gray-600">
                <input type="checkbox" name="allowed_php_versions[]" value="{{ $v }}" {{ in_array($v, $currentPhp) ? 'checked' : '' }} class="rounded border-gray-600 text-blue-600">
                PHP {{ $v }}
            </label>
            @endforeach
        </div>
    </div>

    <!-- Allowed Vhost Templates (for PHP sites) -->
    <div>
        <label class="block text-sm text-gray-400 mb-2">{{ __('Allowed Vhost Templates') }}</label>
        <p class="text-xs text-gray-500 mb-3">{{ __('CloudPanel vhost templates available for PHP sites.') }}</p>
        @php $currentTpl = old('allowed_vhost_templates', isset($plan) ? ($plan->allowed_vhost_templates ?? []) : ['WordPress','Generic','Laravel 13','Laravel 12']); @endphp
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Support\SiteOptions::get('vhost_templates') as $tpl)
            <label class="flex items-center gap-2 px-3 py-1.5 rounded-md border text-xs cursor-pointer cs-chip border-gray-700 bg-gray-800/50 text-gray-400 hover:border-gray-600">
                <input type="checkbox" name="allowed_vhost_templates[]" value="{{ $tpl }}" {{ in_array($tpl, $currentTpl) ? 'checked' : '' }} class="rounded border-gray-600 text-blue-600 h-3 w-3">
                {{ $tpl }}
            </label>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-4">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_free" value="1" {{ old('is_free', isset($plan) && $plan->is_free ? 1 : 0) ? 'checked' : '' }} class="rounded border-gray-600 text-blue-600">
            <span class="text-sm text-gray-300">{{ __('Free Plan (no payment required)') }}</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', isset($plan) ? $plan->is_active : 1) ? 'checked' : '' }} class="rounded border-gray-600 text-blue-600">
            <span class="text-sm text-gray-300">{{ __('Active (visible to clients)') }}</span>
        </label>
    </div>

    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg transition font-semibold">{{ isset($plan) ? __('Update Plan') : __('Create Plan') }}</button>
</form>
@endsection
