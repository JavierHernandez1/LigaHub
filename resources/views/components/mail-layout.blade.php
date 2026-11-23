@props(['heading'])
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;background:#101013;color:#efeff4;font-family:Arial,sans-serif">
<table role="presentation" style="width:100%;border-collapse:collapse"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" style="width:100%;max-width:600px;table-layout:fixed;overflow-wrap:anywhere;border:1px solid #39393f;border-collapse:collapse;background:#19191e">
<tr><td style="padding:24px;border-bottom:3px solid #c82037;font-size:24px;font-weight:bold">Liga<span style="color:#ff7f89">Hub</span></td></tr>
<tr><td style="padding:24px;line-height:1.6"><h1 style="font-size:24px;margin:0 0 18px">{{ $heading }}</h1>{{ $slot }}</td></tr>
<tr><td style="padding:18px 24px;border-top:1px solid #39393f;color:#c0c0ca;font-size:12px">Fútbol amateur · LigaHub</td></tr>
</table>
</td></tr></table>
</body>
</html>
