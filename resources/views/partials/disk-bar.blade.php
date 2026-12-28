{{-- used and limit in bytes; without a limit only the number --}}
@php $percent = \App\Support\Disk::percent((int) $used, $limit ?? null); @endphp
<span class="block">
    <span>{{ $label ?? __('Disk space') }}: <strong>{{ \App\Support\Disk::human($used) }} / {{ ($limit ?? null) ? \App\Support\Disk::human($limit) : '∞' }}</strong>@if($percent !== null) ({{ $percent }}%)@endif</span>
    @if($percent !== null)
    <span class="block mt-1" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $percent) }}" aria-label="{{ $label ?? __('Disk space') }}" style="height:6px;border-radius:3px;background:rgba(128,128,128,.25);overflow:hidden">
        <span class="block" style="height:100%;border-radius:3px;width:{{ min(100, $percent) }}%;background:{{ $percent >= 100 ? '#dc2626' : ($percent >= 80 ? '#d97706' : '#2563eb') }}"></span>
    </span>
    @endif
</span>
