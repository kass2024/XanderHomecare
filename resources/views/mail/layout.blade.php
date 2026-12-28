<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f3f5f8;font-family:Arial,Helvetica,sans-serif;color:#1e2848;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden;">
        <tr><td style="background:#132a56;color:#ffffff;padding:20px 28px;font-size:20px;font-weight:bold;">Xander Care</td></tr>
        <tr><td style="padding:28px;font-size:15px;line-height:1.6;">@yield('content')</td></tr>
        <tr><td style="padding:18px 28px;background:#f8f6f2;font-size:13px;color:#4b5563;">
            Xander Care · {{ $site->setting('phone') }} · {{ config('mail.from.address') }}<br>
            <a href="{{ route('home') }}" style="color:#132a56;">{{ parse_url(route('home'), PHP_URL_HOST) }}</a>
        </td></tr>
    </table>
</body>
</html>
