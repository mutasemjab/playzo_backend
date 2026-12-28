@extends('admin.layouts.app')
@section('title', __('activity.players'))
@section('content')
@include('admin.players.style')
<div class="d-flex flex-wrap align-items-center gap-3 mb-4">
    <h2 class="mb-0">{{ __('activity.players') }} <span class="text-muted fs-5">{{ number_format($players->total()) }}</span></h2>
    <a class="btn btn-primary ms-auto" href="{{ route('admin.insights') }}"><i class="bi bi-bar-chart"></i> {{ __('activity.insights') }}</a>
</div>
<form class="card p-3 mb-3"><div class="d-flex flex-wrap gap-2">
    <input type="search" class="form-control flex-grow-1" style="width: min(100%,300px)" name="search" maxlength="120" value="{{ request('search') }}" aria-label="{{ __('activity.search') }}" placeholder="{{ __('activity.search') }}">
    <input class="form-control text-uppercase" style="width:115px" dir="ltr" name="country" maxlength="2" placeholder="JO" aria-label="{{ __('activity.country') }}" value="{{ request('country') }}">
    <button class="btn btn-primary">{{ __('activity.filter') }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.players.index') }}">{{ __('activity.clear') }}</a>
</div></form>
<div class="card table-responsive mb-3">
<table class="table align-middle stats-table">
<thead><tr>
    @foreach(['identity','country','joined','last_play','games','rounds','duration'] as $key)<th>{{ __('activity.'.$key) }}</th>@endforeach
    <th></th>
</tr></thead>
<tbody>
@forelse($players as $row)
<tr>
    <td><a href="{{ route('admin.players.show', $row->id) }}" class="fw-bold"><bdi>{{ $row->name }}</bdi></a> <small class="text-muted">#{{ $row->id }}</small>
        <div dir="ltr" class="small text-muted">{{ $row->email }}</div><bdi class="small" dir="ltr">{{ $row->phone }}</bdi></td>
    <td>{{ $row->country ?? '—' }}</td><td><bdi>{{ substr($row->created_at,0,10) }}</bdi></td>
    <td><bdi>{{ $row->last_play ?? '—' }}</bdi></td>
    <td>{{ $row->games ?? 0 }}</td><td>{{ $row->rounds ?? 0 }}</td>
    <td><bdi>{{ App\Services\Players\ActivityReport::clock($row->duration) }}</bdi></td>
    <td><a href="{{ route('admin.players.show', $row->id) }}" class="btn btn-sm btn-outline-primary">{{ __('activity.show') }}</a></td>
</tr>
@empty
<tr><td colspan="8" class="text-center p-4">{{ __('playzo.empty') }}</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $players->links() }}
@endsection
