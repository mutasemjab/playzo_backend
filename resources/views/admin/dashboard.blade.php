@extends('admin.layouts.app')
@section('content')
<div class="d-flex align-items-center justify-content-between gap-2 mb-4">
    <h2 class="fw-bold mb-0">{{ __('messages.dashboard') }}</h2>
    @can('view-players')
        <a class="btn btn-outline-primary ms-auto" href="{{ route('admin.insights') }}">{{ __('activity.insights') }}</a>
    @endcan
    @can('manage-games')
        <a class="btn btn-primary" href="{{ route('admin.games.create') }}">+ {{ __('playzo.add') }}</a>
    @endcan
</div>
<div class="row g-3 mb-4">
    @foreach($stats as $key => $value)
        <div class="col-6 col-xl-3">
            <div class="card p-4 h-100">
                <div class="text-muted">{{ __('playzo.'.$key) }}</div>
                <strong class="fs-2 mt-2">{{ number_format($value) }}</strong>
            </div>
        </div>
    @endforeach
</div>
<div class="card p-4">
    <h4>{{ __('playzo.trending') }}</h4>
    @forelse($trending as $game)
        <div class="d-flex align-items-center gap-3 py-3 border-bottom">
            <span class="text-muted">{{ $loop->iteration }}</span>
            <strong>{{ $game->name }}</strong>
            <span class="ms-auto">{{ $game->players_24h }} {{ __('playzo.players_day') }}</span>
        </div>
    @empty
        <p class="text-muted">{{ __('playzo.empty') }}</p>
    @endforelse
</div>
@endsection
