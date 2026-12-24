<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FreeNetly')</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1b2430;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">
        <tr>
            <td style="padding:22px 28px;border-bottom:1px solid #e2e8f0;">
                <strong style="font-size:18px;color:#068fff;">FreeNetly</strong>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:15px;line-height:1.6;">
                @yield('content')
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
                FreeNetly billing and support
            </td>
        </tr>
    </table>
</body>
</html>
