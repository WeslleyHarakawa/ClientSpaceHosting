<option value="">—</option>
@foreach(\App\Support\CountryList::all() as $code => $name)
    <option value="{{ $code }}" @selected(($selected ?? '') === $code)>{{ $name }}</option>
@endforeach
