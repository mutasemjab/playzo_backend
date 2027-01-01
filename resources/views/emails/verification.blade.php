<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['ar', 'ur'], true) ? 'rtl' : 'ltr' }}">
<body style="font-family:Arial,sans-serif;background:#f1f1f7;padding:28px;">
<div style="max-width:440px;margin:auto;background:#11121b;border-radius:22px;padding:30px;color:#fff;">
    <b style="font-size:26px;color:#c2fc58" dir="ltr">Playzo</b>
    <h2>{{ __('access.'.$purpose) }}</h2>
    <p style="line-height:1.6">{{ __('access.enter') }}</p>
    <div dir="ltr" style="background:#2a2441;color:#c2fc58;letter-spacing:9px;font-weight:bold;text-align:center;padding:20px;font-size:32px;border-radius:14px">{{ $code }}</div>
    <p style="color:#ddd9ec;line-height:1.6">{{ __('access.ignore') }}</p>
</div>
</body>
</html>
