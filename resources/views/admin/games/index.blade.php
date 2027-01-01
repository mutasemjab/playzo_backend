@extends('admin.layouts.app')
@section('title', __($originals ? 'activity.originals' : 'playzo.games'))
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
    <h2>{{ __($originals ? 'activity.originals' : 'playzo.games') }}</h2>
    <a href="{{ route('admin.games.create') }}" class="btn btn-primary">+ {{ __('playzo.add') }}</a>
</div>
<form action="{{ route('admin.entry-mode') }}" method="post"
      class="alert alert-{{ $entryMode ? 'warning' : 'light' }} border d-flex flex-wrap align-items-center justify-content-between gap-3">
    @csrf @method('PUT')
    <div><strong>{{ __('playzo.entry_mode') }}: {{ __('playzo.'.($entryMode ? 'on' : 'off')) }}</strong><br>{{ __('playzo.entry_mode_hint') }}</div>
    <button name="on" value="{{ $entryMode ? 0 : 1 }}" class="btn btn-{{ $entryMode ? 'dark' : 'primary' }}">{{ __('playzo.'.($entryMode ? 'turn_off' : 'turn_on')) }}</button>
</form>
<form class="d-flex gap-2 mb-3">
    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('messages.Search') }}">
    <div style="min-width:140px">
        <select name="status" class="form-select">
            <option value="">{{ __('messages.All Status') }}</option>
            @foreach(['pending','published','rejected','archived'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('playzo.'.$status) }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-dark">{{ __('messages.Search') }}</button>
</form>
<div class="card table-responsive mb-3">
<table class="table align-middle mb-0">
    <thead><tr>
        @foreach(['name','category','developer','plays','status'] as $key)
            <th>{{ __('playzo.'.$key) }}</th>
        @endforeach
        <th></th>
    </tr></thead>
    <tbody>
    @forelse($games as $game)
        <tr>
            <td><strong>{{ $game->name }}</strong></td>
            <td>{{ app()->isLocale('ar') ? $game->category->name_ar : $game->category->name }}</td>
            <td>{{ $game->developer?->email ?? 'Playzo' }}</td>
            <td>{{ number_format($game->players_sum_plays ?? 0) }}</td>
            <td><span class="badge text-bg-{{ $game->status === 'published' ? 'success' : 'secondary' }}">{{ __('playzo.'.$game->status) }}</span></td>
            <td><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.games.edit', $game) }}">{{ __('messages.Edit') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center">{{ __('playzo.empty') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $games->links() }}
<details class="card p-3">
    <summary>{{ __('playzo.new_category') }}</summary>
    <form action="{{ route('admin.categories.store') }}" method="post" class="d-flex flex-wrap gap-2 mt-3">
        @csrf
        @foreach(['name','name_ar','slug'] as $key)
            <label>{{ __('playzo.'.$key) }}<input required class="form-control" name="{{ $key }}" value="{{ old($key) }}"></label>
        @endforeach
        <button class="btn btn-dark align-self-end">{{ __('messages.Save') }}</button>
    </form>
</details>
@endsection
