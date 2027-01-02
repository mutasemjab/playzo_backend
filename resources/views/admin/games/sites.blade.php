@extends('admin.layouts.app')
@section('title', __('sites.heading'))
@php
    // A game from each site ran in an app-like frame on 2027-01-01.
    $sites = [
        'gamepix' => ['GamePix', '29,600', 'https://www.gamepix.com', 'https://play.gamepix.com/GAME/embed?sid='.(config('playzo.gamepix_sid') ?: 'SID')],
        'gamemonetize' => ['GameMonetize', '39,700', 'https://gamemonetize.com/games', 'https://html5.gamemonetize.co/…/'],
        'gamearter' => ['GameArter', '1,880', 'https://www.gamearter.com/games', 'https://www.gamearter.com/game/GAME/'],
        'htmlgames' => ['HTMLGames', '1,270', 'https://www.htmlgames.com/html5-games-for-your-site/', 'https://cdn.htmlgames.com/GAME/index.html'],
        'idev' => ['iDev.Games', '1,000', 'https://idev.games/free-html5-games-for-your-website', 'https://idev.games/embed/GAME'],
        'onlinegames' => ['OnlineGames.io', '260', 'https://www.onlinegames.io/t/embeddable-games-for-websites/', 'https://www.onlinegames.io/games/…/index.html'],
        'mentogames' => ['Mentogames', '50', 'https://mentogames.com/for-websites', 'https://mentogames.com/embed/GAME'],
    ];
@endphp
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
    <h2>{{ __('sites.heading') }}</h2>
    <a href="{{ route('admin.games.create') }}" class="btn btn-primary">+ {{ __('playzo.add') }}</a>
</div>
<p>{{ __('sites.intro') }}</p>
<div class="alert alert-warning">{{ __('sites.note') }}</div>
<div class="row g-3 mb-3">
    @foreach($sites as $key => [$name, $count, $url, $link])
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 p-3 d-flex flex-column gap-2">
                <div class="d-flex justify-content-between gap-2"><strong>{{ $name }}</strong><span class="text-muted">{{ __('sites.count', ['count' => $count]) }}</span></div>
                <div>{{ __('sites.steps.'.$key) }}</div>
                <div class="text-muted small">{{ __('sites.link') }}</div>
                <code dir="ltr" class="text-break">{{ $link }}</code>
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark mt-auto">{{ __('sites.open') }} <i class="bi bi-box-arrow-up-right"></i></a>
            </div>
        </div>
    @endforeach
</div>
<div class="alert alert-danger"><strong>{{ __('sites.blocked') }}</strong><br>{{ __('sites.blocked_hint') }}</div>
@endsection
