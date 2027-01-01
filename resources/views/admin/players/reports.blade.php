@extends('admin.layouts.app')
@section('title', __('activity.reports'))
@section('content')
<h2 class="mb-4">{{ __('activity.reports') }}</h2>
<div class="card table-responsive mb-3">
<table class="table align-middle">
<thead><tr><th>{{ __('activity.reported') }}</th><th>{{ __('activity.reports') }}</th><th>{{ __('activity.last_report') }}</th></tr></thead>
<tbody>
@forelse($reports as $row)
<tr>
    <td><a href="{{ route('admin.players.show', $row->id) }}" class="fw-bold"><bdi>{{ $row->name }}</bdi></a> <small class="text-muted">#{{ $row->id }}</small></td>
    <td>{{ $row->total }}</td><td><bdi>{{ $row->latest }}</bdi></td>
</tr>
@empty
<tr><td colspan="3" class="text-center p-4">{{ __('playzo.empty') }}</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $reports->links() }}
@endsection
