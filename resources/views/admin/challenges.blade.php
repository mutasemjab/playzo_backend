@extends('admin.layouts.app')
@section('title', __('playzo.challenges'))
@section('content')
<h2>{{ __('playzo.challenges') }}</h2>
<form class="card p-4 my-4" method="post" action="{{ route('admin.challenges.store') }}">
    @csrf
    <div class="row g-3">
        <label class="col-md-6">{{ __('playzo.name') }}
            <select class="form-select" required name="game_id">
                @foreach($games as $game)
                    <option value="{{ $game->id }}" @selected(old('game_id') == $game->id)>{{ $game->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-6">{{ __('playzo.title') }}<input required class="form-control" name="title" value="{{ old('title') }}"></label>
        @foreach(['target','time_limit','starts_at','ends_at'] as $field)
            <label class="col-md-3">{{ __('playzo.'.$field) }}
                <input class="form-control" name="{{ $field }}" @required($field !== 'time_limit')
                    type="{{ str_ends_with($field, '_at') ? 'datetime-local' : 'number' }}" value="{{ old($field) }}">
            </label>
        @endforeach
    </div>
    <div class="mt-3"><button class="btn btn-primary">{{ __('messages.Save') }}</button></div>
</form>
<div class="card table-responsive mb-3">
<table class="table align-middle mb-0">
    <thead><tr>
        @foreach(['title','name','target','time_limit','starts_at','ends_at'] as $key)
            <th>{{ __('playzo.'.$key) }}</th>
        @endforeach
        <th></th>
    </tr></thead>
    <tbody>
        @foreach($challenges as $challenge)
            <tr>
                <td>{{ $challenge->title }}</td><td>{{ $challenge->game->name }}</td>
                <td>{{ $challenge->target }}</td><td>{{ $challenge->time_limit ?? '—' }}</td>
                <td>{{ $challenge->starts_at }}</td><td>{{ $challenge->ends_at }}</td>
                <td>@if($challenge->ends_at->isFuture())
                    <form method="post" action="{{ route('admin.challenges.destroy', $challenge) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">{{ __('playzo.stop') }}</button>
                    </form>
                @endif</td>
            </tr>
        @endforeach
    </tbody>
</table>
</div>
{{ $challenges->links() }}
@endsection
