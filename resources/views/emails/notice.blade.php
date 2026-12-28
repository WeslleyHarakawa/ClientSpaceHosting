@php
    use App\Support\Letter;
    $color = Letter::color($tone ?? null);
    $logo = Letter::logo();
    $src = ! $logo ? null : (isset($message) ? $message->embedData($logo['data'], 'logo.png', $logo['mime']) : 'data:'.$logo['mime'].';base64,'.base64_encode($logo['data']));
    $font = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ $lang ?? 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light only">
<meta name="supported-color-schemes" content="light only">
<title>{{ $subject }}</title>
<style>
    :root { color-scheme: light only; }
    @media (max-width: 600px) {
        .outer { padding: 0 !important; }
        .card { border-radius: 0 !important; border-left: 0 !important; border-right: 0 !important; }
        .pad { padding-left: 22px !important; padding-right: 22px !important; }
        .title { font-size: 22px !important; }
        .btn { width: 100% !important; }
        .btn a { display: block !important; text-align: center !important; }
    }
</style>
</head>
<body style="margin:0;padding:0;background:#eef1f6;-webkit-text-size-adjust:100%;{{ $font }}">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $lines[0] ?? '' }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef1f6"><tr><td class="outer" align="center" style="padding:36px 16px">
    <table role="presentation" class="card" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid #dfe4ec;border-radius:14px;border-collapse:separate;overflow:hidden">
        <tr><td style="height:5px;line-height:5px;font-size:0;background:{{ $color }}">&nbsp;</td></tr>
        <tr><td class="pad" style="padding:26px 36px 22px;border-bottom:1px solid #edf0f5;{{ $font }}">
            @if($src)
                <img src="{{ $src }}" alt="{{ $brand }}" width="{{ $logo['width'] }}" height="{{ $logo['height'] }}" style="display:block;border:0;width:{{ $logo['width'] }}px;height:{{ $logo['height'] }}px;font-size:20px;font-weight:700;color:#0f172a">
            @else
                <span style="font-size:20px;line-height:1.3;font-weight:700;color:#0f172a">{{ $brand }}</span>
            @endif
        </td></tr>
        <tr><td class="pad" style="padding:32px 36px 34px;color:#334155;{{ $font }}">
            <h1 class="title" style="margin:0 0 20px;font-size:24px;line-height:1.3;font-weight:700;color:#0f172a">{{ $subject }}</h1>
            <p style="margin:0 0 14px;font-size:16px;line-height:1.6">{{ $hello }}</p>
            @foreach($lines as $line)
                <p style="margin:0 0 14px;font-size:16px;line-height:1.6;overflow-wrap:anywhere">{{ $line }}</p>
            @endforeach
            @if(! empty($facts))
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0 6px;background:#f7f9fc;border:1px solid #e6eaf1;border-radius:10px;border-collapse:separate">
                    @foreach($facts as [$label, $value])
                        <tr>
                            <td valign="top" style="padding:12px 8px 12px 18px;font-size:14px;line-height:1.5;color:#64748b;{{ $loop->last ? '' : 'border-bottom:1px solid #e6eaf1;' }}{{ $font }}">{{ $label }}</td>
                            <td valign="top" align="right" style="padding:12px 18px 12px 8px;font-size:15px;line-height:1.5;font-weight:600;color:#0f172a;overflow-wrap:anywhere;{{ $loop->last ? '' : 'border-bottom:1px solid #e6eaf1;' }}{{ $font }}">{{ $value }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
            @if(! empty($url) && ! empty($button))
                <table role="presentation" class="btn" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0 0"><tr><td class="btn" align="center" bgcolor="{{ $color }}" style="border-radius:9px">
                    <a href="{{ $url }}" style="display:inline-block;padding:14px 28px;font-size:16px;line-height:1.3;font-weight:600;color:#ffffff;text-decoration:none;border-radius:9px;{{ $font }}">{{ $button }}</a>
                </td></tr></table>
                <p style="margin:18px 0 0;font-size:13px;line-height:1.5;color:#64748b;overflow-wrap:anywhere;word-break:break-word">{{ $url }}</p>
            @endif
        </td></tr>
        <tr><td class="pad" style="padding:22px 36px 24px;background:#f7f9fc;border-top:1px solid #edf0f5;font-size:13px;line-height:1.6;color:#64748b;{{ $font }}">
            <strong style="color:#334155">{{ $brand }}</strong><br>
            @foreach(Letter::company() as $row){{ $row }}<br>@endforeach
            <span style="display:block;margin-top:10px">{{ $footer }}</span>
            @if(Letter::powered())
                <span style="display:block;margin-top:14px;padding-top:14px;border-top:1px solid #e6eaf1">Powered by <a href="https://clientspace.info" style="color:#2563eb;font-weight:600;text-decoration:none">ClientSpace</a></span>
            @endif
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
