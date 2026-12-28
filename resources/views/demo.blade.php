<!doctype html>
<html lang="{{ $language }}" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Playzo Arcade</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#111125;color:white;overflow:hidden;font:16px system-ui;touch-action:none;user-select:none}
        canvas{display:block;width:100vw;height:100dvh}
        section{position:absolute;inset:0;display:flex;align-items:center;justify-content:end;flex-direction:column;background:linear-gradient(transparent 38%,#08091a22 64%,#090a1af7);padding-bottom:6vh}
        section[hidden]{display:none}
        h1{position:absolute;top:6vh;margin:0;font:italic 1000 clamp(32px,12vw,70px)/.95 Arial,sans-serif;letter-spacing:-.06em;text-transform:uppercase;max-width:90%;text-align:center;text-shadow:0 4px 0 #8244dc,0 12px 40px #301387}
        p{margin:14px 5%;text-align:center;text-shadow:0 2px 5px #09081e;font-weight:650}
        button{font:bold 19px system-ui;border:0;min-width:49%;background:#bcfc67;color:#14151c;padding:13px 32px;border-radius:50px;cursor:pointer;box-shadow:0 4px #6f9e2f}
        button:active{transform:translateY(3px)}
        #hud{position:absolute;inset:12px 14px auto;display:flex;justify-content:space-between;pointer-events:none}
        #hud[hidden]{display:none}b{padding:6px 14px;background:#11122dcc;font:bold 22px system-ui;border-radius:14px}
    </style>
    <script src="{{ asset('assets/playzo/demo.js') }}" defer></script>
</head>
<body data-game="{{ $game }}">
    <canvas></canvas>
    <div id="hud" hidden><b id="points"></b><b id="clock"></b></div>
    <section @if(request()->boolean('embed')) hidden @endif><h1 dir="ltr"></h1><p></p><button>{{ $language === 'ar' ? 'العب الآن ◀' : 'Play now ▶' }}</button></section>
</body>
</html>
