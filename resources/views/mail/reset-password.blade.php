<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.reset_mail_subject') }}</title>
</head>
@php($alignment = $direction === 'rtl' ? 'right' : 'left')
@php($lifetime = (new \NumberFormatter($locale, \NumberFormatter::DECIMAL))->format($minutes))
<body style="margin:0;padding:0;background:#f4f7f8;color:#23324a;font-family:Tahoma,Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7f8">
    <tr><td align="center" style="padding:32px 16px">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #dfe7ea;border-radius:16px">
            <tr><td align="{{ $alignment }}" style="padding:22px 26px;background:#edf8f5;border-bottom:1px solid #d9ebe7;border-radius:16px 16px 0 0">
                <table role="presentation" cellspacing="0" cellpadding="0"><tr>
                    <td><img src="{{ isset($message) ? $message->embed(public_path('images/brand/jobmetric-transparent.png')) : asset('images/brand/jobmetric-transparent.png') }}" width="36" height="36" alt="" style="display:block;border:0"></td>
                    <td style="padding:0 10px;color:#174b43;font-size:16px;font-weight:bold">{{ $siteName }}</td>
                </tr></table>
            </td></tr>
            <tr><td align="{{ $alignment }}" style="padding:28px 26px">
                <h1 style="margin:0 0 12px;color:#17283e;font-size:25px;line-height:1.55">{{ __('auth.reset_mail_subject') }}</h1>
                <p style="margin:0 0 22px;color:#4f6073;font-size:15px;line-height:1.9">{{ __('auth.reset_mail_line1', ['site' => $siteName]) }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0"><tr>
                    <td bgcolor="#137b66" style="border-radius:8px">
                        <a href="{{ $url }}" style="display:inline-block;padding:12px 21px;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;line-height:1.5">{{ __('auth.reset_mail_action') }}</a>
                    </td>
                </tr></table>
                <p style="margin:18px 0 0;color:#45586d;font-size:13px;line-height:1.85">{{ __('auth.reset_mail_line2', ['count' => $lifetime]) }}</p>
            </td></tr>
            <tr><td align="{{ $alignment }}" style="padding:18px 26px;border-top:1px solid #e6ecef">
                <p style="margin:0 0 8px;color:#536478;font-size:13px;line-height:1.8">{{ __('auth.reset_mail_line3') }}</p>
                <p style="margin:0 0 5px;color:#536478;font-size:12px;line-height:1.8">{{ __('auth.reset_mail_fallback') }}</p>
                <div dir="ltr" style="text-align:left;overflow-wrap:anywhere;word-break:break-all;font-size:11px;line-height:1.7"><a href="{{ $url }}" style="color:#136b59">{{ $url }}</a></div>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
