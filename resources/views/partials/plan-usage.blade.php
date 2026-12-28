{{-- what a plan includes and how much of it the signed-in client already uses --}}
@php $uid = auth()->id(); @endphp
<span>{{ __('Sites') }}: <strong>{{ $plan->usedBy($uid) }} / {{ $plan->max_sites ?? '∞' }}</strong></span>
@if($plan->allowsRedirects())
    <span>· {{ __('Redirects') }}: <strong>{{ $plan->usedBy($uid, true) }} / {{ $plan->max_redirects ?? '∞' }}</strong></span>
@endif
@include('partials.disk-bar', ['used' => \App\Support\Disk::used($uid, $plan->id), 'limit' => $plan->diskLimit()])
