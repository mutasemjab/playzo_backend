<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <link rel="icon" href="{{ asset('assets/playzo/mark.png') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#0c0c14">
    <title>Playzo · {{ $share?->game->name ?? 'ألعاب فورية' }}</title>
    @if($share)
        <meta property="og:title" content="{{ $share->game->name }} · Playzo">
        <meta property="og:description" content="{{ $share->score === null ? $share->game->description : 'وصلت '.$share->score.' نقطة! بتقدر تتغلب علي؟' }}">
        @if($share->game->cover)<meta property="og:image" content="{{ $share->game->coverUrl() }}">@endif
    @endif
    <link rel="stylesheet" href="{{ asset('assets/playzo/player.css').'?v=3' }}">
    <script type="module" src="{{ asset('assets/playzo/player.js').'?v=3' }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/playzo/brand.css') }}">
</head>
<body data-api="{{ url('api/v1') }}" data-code="{{ $share?->code }}">
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
    <symbol id="heart" viewBox="0 0 24 24"><path d="M12 21 3.8 13C-3 6 6-1 12 6c6-7 15 0 8.2 7Z"/></symbol>
    <symbol id="share" viewBox="0 0 24 24"><path d="m14 3 8 8-8 8v-5c-6 0-9 1-12 6 1-9 5-12 12-12Z"/></symbol>
    <symbol id="cup" viewBox="0 0 24 24"><path d="M6 3h12v5c0 10-12 10-12 0Zm6 12v6m-4 0h8M6 5H2c0 4 1 6 5 6M18 5h4c0 4-1 6-5 6"/></symbol>
    <symbol id="user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 5 0 0 1 16 0v2"/></symbol>
    <symbol id="up" viewBox="0 0 24 24"><path d="m5 15 7-7 7 7"/></symbol>
    <symbol id="info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 16v-5m0-4v.25"/></symbol>
    <symbol id="refresh" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 2-6L3 8m0-6v6h6"/></symbol>
</svg>
<header>
    <a class="logo" href="{{ url('/') }}" dir="ltr"><img width="37" height="37" src="{{ asset('assets/playzo/mark.png') }}" alt="">Playzo</a>
    <nav>
        <button class="selected" data-feed="feed">لك</button>
        <button data-feed="originals">ألعابنا</button>
        <button data-feed="trending">رائج</button>
        <button data-feed="everyone">الكل بيلعبها</button>
        <button id="competitions">تحديات</button>
    </nav>
    <button id="profile" class="pill"><svg><use href="#user"/></svg><span>دخول</span></button>
</header>
<main>
    <aside>
        <div class="section-title"><h2>الطابور</h2><span id="position"></span></div>
        <div id="queue"></div>
        <div class="tip">استخدم ↑ ↓ للتنقل بين الألعاب</div>
    </aside>
    <div class="stage" id="stage">
        <div id="screen">
            <div id="loading" role="status">جاري التحميل…</div>
        </div>
        <div class="controls" id="gestures">
            <div class="handle"></div>
            <div id="provider" hidden dir="ltr">Play <a id="credit" rel="noopener noreferrer" target="_blank"></a> free on <a target="_blank" rel="noopener noreferrer" href="https://mentogames.com">Mentogames</a></div>
            <div id="banner" hidden></div>
            <div class="line">
                <button id="details"><strong id="title" dir="auto">Playzo</strong><span id="meta">اسحب للأعلى للعبة التالية</span></button>
                <button id="reload" title="إعادة التشغيل"><svg><use href="#refresh"/></svg></button>
                <button id="favorite" title="المفضلة"><svg><use href="#heart"/></svg></button>
                <button id="board" title="الترتيب"><svg><use href="#cup"/></svg></button>
                <button id="share-game" title="مشاركة"><svg><use href="#share"/></svg></button>
            </div>
            <button id="swipe">اسحب للأعلى للّعبة التالية <svg><use href="#up"/></svg></button>
        </div>
    </div>
    <div class="arrows">
        <button id="prev" aria-label="السابقة"><svg><use href="#up"/></svg></button>
        <button id="next" aria-label="التالية"><svg><use href="#up"/></svg></button>
    </div>
</main>
<dialog id="sheet">
    <button id="close" aria-label="إغلاق">×</button>
    <div id="content"></div>
</dialog>
<div id="toast" role="status" hidden></div>
</body>
</html>
