@php $brand = \App\Support\Brand::class; @endphp
@if($brand::logo() === '')
<span class="cs-logo {{ $class ?? '' }}" style="display:block;width:{{ $width }}px;font-size:22px;font-weight:800;line-height:1.2">{{ $brand::name() }}</span>
@else
<img src="{{ $brand::logo() }}" alt="{{ $brand::name() }}" class="cs-logo cs-logo-light {{ $class ?? '' }}" style="width:{{ $width }}px">
<img src="{{ $brand::logo(true) }}" alt="{{ $brand::name() }}" class="cs-logo cs-logo-dark {{ $class ?? '' }}" style="width:{{ $width }}px">
@endif
