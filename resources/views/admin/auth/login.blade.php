<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <link rel="icon" href="{{ asset('assets/playzo/mark.png') }}">
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Playzo · {{ __('messages.dashboard') }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100dvh;background:radial-gradient(ellipse at top,#322378,transparent 65%),#0f1021;color:white;font:16px system-ui;display:grid;place-items:center}
        form{width:min(90vw,390px);border-radius:24px;border:1px solid #ffffff21;background:#191831;padding:36px;box-shadow:0 20px 70px #06031988}
        h1{font-size:36px;letter-spacing:-2px;margin:0;color:#b4ff72}a{float:inline-end;color:#cdc8ff}label,input,button{display:block;width:100%}
        label{margin:18px 0;color:#dedaf4}input,button{margin-top:7px;padding:14px;border-radius:10px;font:inherit;border:1px solid #484665;background:#0e0e22;color:white}
        button{background:#b4ff72;color:#131923;border:0;font-weight:bold;cursor:pointer}p{color:#ff9c91}
    </style>
    <link rel="stylesheet" href="{{ asset('assets/playzo/brand.css') }}">
</head>
<body>
<form method="post" action="{{ route('admin.login') }}">
    @csrf
    <a href="?lang={{ app()->isLocale('ar') ? 'en' : 'ar' }}">{{ app()->isLocale('ar') ? 'EN' : 'عربي' }}</a>
    <h1 dir="ltr" class="login-brand"><img width="54" height="54" src="{{ asset('assets/playzo/mark.png') }}" alt="">Playzo</h1>
    <h2>{{ __('messages.dashboard') }}</h2>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <label>{{ __('playzo.user') }}<input name="username" autocomplete="username" required value="{{ old('username') }}"></label>
    <label>{{ __('playzo.password') }}<input name="password" autocomplete="current-password" type="password" required></label>
    <button>{{ __('playzo.sign_in') }}</button>
</form>
</body>
</html>
