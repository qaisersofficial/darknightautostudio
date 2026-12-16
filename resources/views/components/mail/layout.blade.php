@props(['title', 'settings'])
<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:24px 16px;background:#fdfdfd;color:#0d141a;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5;">
    <div style="max-width:600px;margin:0 auto;">
        {{ $slot }}
        <p style="margin-top:32px;color:#595959;">{{ $settings->business_name }}<br>{{ $settings->street }}, {{ $settings->city }}, {{ $settings->province }} {{ $settings->postal_code }}<br>{{ $settings->phone }}</p>
    </div>
</body>
</html>
