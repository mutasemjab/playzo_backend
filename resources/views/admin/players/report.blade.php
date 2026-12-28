@extends('admin.layouts.app')
@section('title', __($player ? 'activity.title' : 'activity.insights'))
@section('content')
@include('admin.players.style')
<div class="d-flex align-items-center flex-wrap gap-3 mb-3">
    <h2 class="m-0">{{ __($player ? 'activity.title' : 'activity.insights') }}</h2>
    @if($player)
        @can('manage-notifications')
            <a class="btn btn-primary" href="{{ route('admin.notifications.index',['player'=>$player->id]) }}"><i class="bi bi-bell"></i> {{ __('notices.toPlayer') }}</a>
        @endcan
    @endif
    <a class="btn btn-outline-primary ms-auto" href="{{ route('admin.players.index') }}">{{ __('activity.players') }}</a>
</div>
@if($player)
<div class="card p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-3">
        <strong class="fs-5"><bdi>{{ $player->name }}</bdi></strong><bdi>{{ $player->email }}</bdi><bdi dir="ltr">{{ $player->phone }}</bdi><span>{{ $player->country }}</span>
        <span>{{ __('activity.joined') }} <bdi>{{ $player->created_at?->format('Y-m-d') }}</bdi></span>
        <bdi>{{ number_format($player->xp) }} XP</bdi>
    </div>
    <div class="text-muted mt-1">{{ __('activity.interest') }} · {{ $player->categories->pluck(app()->isLocale('ar') ? 'name_ar' : 'name')->join(' · ') ?: '—' }}</div>
</div>
@endif
<form class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        @foreach(['from','to'] as $key)
            <label class="col-sm-6 col-xl-2">{{ __('activity.'.$key) }}<input type="date" class="form-control" name="{{ $key }}" value="{{ $filters[$key] ?? '' }}"></label>
        @endforeach
        <label class="col-sm-6 col-xl-2">{{ __('playzo.category') }}
            <select class="form-select" name="category">
                <option value="">{{ __('activity.all') }}</option>
                @foreach($categories as $category)
                <option @selected(($filters['category'] ?? null) == $category->id) value="{{ $category->id }}">{{ app()->isLocale('ar') ? $category->name_ar : $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-sm-6 col-xl-1">{{ __('activity.country') }}<input name="country" dir="ltr" placeholder="JO" maxlength="2" class="form-control text-uppercase" value="{{ $filters['country'] ?? '' }}"></label>
        <label class="col-sm-6 col-xl-2">{{ __('activity.sort') }}<select class="form-select" name="sort">
            @foreach(['duration','average','rounds','rating','favorites','shares','last_play', ...($player ? [] : ['audience','repeaters'])] as $key)
                <option @selected(($filters['sort'] ?? null) === $key) value="{{ $key }}">{{ __('activity.'.$key) }}</option>
            @endforeach
        </select></label>
        <div class="col-sm-6 col-xl-3 d-flex gap-2">
            <button class="btn btn-primary">{{ __('activity.filter') }}</button>
            <a href="{{ request()->url() }}" class="btn btn-light">{{ __('activity.clear') }}</a>
        </div>
    </div>
</form>
<div class="stat-head mb-3"><div class="row g-3">
    @foreach([$player ? 'games' : 'audience','rounds','duration','average'] as $metric)
    <div class="col-6 col-lg-3">
        <span>{{ __('activity.'.$metric) }}</span>
        <strong><bdi>{{ in_array($metric,['duration','average']) ? App\Services\Players\ActivityReport::clock($summary->$metric) : number_format($summary->$metric ?? 0) }}</bdi></strong>
    </div>
    @endforeach
</div></div>
<p class="small text-muted">{{ __('activity.explain') }} {{ __('activity.ratings') }}</p>
<h5 class="mt-4 mb-3">{{ __('activity.genres') }}</h5>
@include('admin.players.table',['items'=>$genres,'genre'=>true])
<h5 class="mt-4 mb-3">{{ __('activity.gameReport') }}</h5>
@include('admin.players.table',['items'=>$games,'genre'=>false])
{{ $games->links() }}
@if($sessions)
<h5 class="mt-4 mb-3">{{ __('activity.history') }}</h5>
<div class="card table-responsive mb-3">
<table class="table align-middle stats-table">
<thead><tr>
@foreach(['time','end','games','country','duration','result','state','reason'] as $key)<th>{{ __('activity.'.$key) }}</th>@endforeach
</tr></thead>
<tbody>
@forelse($sessions as $round)
    @php
        $reason = $round->end_reason ?? (!$round->finished_at ? 'active' : ($round->score !== null ? 'scored' : 'played'));
        if ($reason === 'active' && strtotime($round->started_at) < now()->timestamp - config('playzo.max_session_seconds')) $reason = 'expired';
    @endphp
    <tr>
        <td><bdi>{{ $round->started_at }}</bdi></td>
        <td><bdi>{{ $round->finished_at ?? $round->last_pulse_at ?? '—' }}</bdi></td>
        <td><bdi>{{ $round->name }}</bdi></td><td>{{ $round->country ?? '—' }}</td>
        <td>{{ $round->seconds ? App\Services\Players\ActivityReport::clock($round->seconds) : __('activity.unknown') }}</td>
        <td>{{ $round->score ?? '—' }} @if($round->verified) ✓ @endif</td>
        <td><span class="badge text-bg-{{ $reason === 'scored' ? 'success' : 'secondary' }}">{{ __('activity.'.$reason) }}</span></td>
        <td>{{ $round->title ?? '—' }}</td>
    </tr>
@empty
<tr><td colspan="8" class="p-4 text-center">{{ __('activity.noactivity') }}</td></tr>
@endforelse
</tbody>
</table></div>
{{ $sessions->links() }}
@endif
@endsection
