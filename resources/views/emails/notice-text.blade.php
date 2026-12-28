@php
    $text = $subject."\n\n".$hello."\n\n".implode("\n\n", $lines)."\n\n";
    foreach ($facts ?? [] as [$label, $value]) {
        $text .= $label.': '.$value."\n";
    }
    $text .= (empty($facts) ? '' : "\n").(empty($url) ? '' : ($button ?? '').":\n".$url."\n\n")
        ."-- \n".implode("\n", [$brand, ...\App\Support\Letter::company(), $footer])
        .(\App\Support\Letter::powered() ? "\nPowered by ClientSpace - https://clientspace.info" : '')."\n";
@endphp
{!! $text !!}
