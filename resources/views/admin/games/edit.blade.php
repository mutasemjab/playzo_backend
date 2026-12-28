@extends('admin.layouts.app')
@section('title', __('playzo.games'))
@section('content')
<h2 class="mb-4">{{ $game->exists ? $game->name : __('playzo.add') }}</h2>
<form class="card p-4" enctype="multipart/form-data" method="post"
      action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}">
    @csrf
    @if($game->exists) @method('PUT') @endif
    <div class="row g-3">
        <label class="col-md-6">{{ __('playzo.name') }}
            <input class="form-control" name="name" required maxlength="120" value="{{ old('name', $game->name) }}">
        </label>
        <label class="col-md-6">{{ __('playzo.category') }}
            <select class="form-select" name="category_id" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $game->category_id) == $category->id)>{{ app()->isLocale('ar') ? $category->name_ar : $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-12">{{ __('playzo.description') }}
            <textarea class="form-control" rows="3" name="description" required>{{ old('description', $game->description) }}</textarea>
        </label>
        <label class="col-12">{{ __('playzo.url') }}
            <input class="form-control" dir="ltr" name="url" @readonly($game->catalog_key) placeholder="https://" required value="{{ old('url', $game->url) }}">
        </label>
        @foreach(['cover_url', 'preview_url'] as $field)
            <label class="col-md-6">{{ __('playzo.'.$field) }}
                <input class="form-control" type="url" dir="ltr" name="{{ $field }}" value="{{ old($field, $field === 'cover_url' ? (str_starts_with($game->cover ?? '', 'https://') ? $game->cover : '') : $game->preview_url) }}">
            </label>
        @endforeach
        <label class="col-md-6">{{ __('playzo.image') }}
            <input class="form-control" type="file" name="image" accept="image/png,image/jpeg,image/webp">
        </label>
        <div class="col-md-6">
            @if($game->cover)<img src="{{ $game->coverUrl() }}" referrerpolicy="no-referrer" height="80" alt="">@endif
        </div>
        @foreach(['target_score','max_score'] as $field)
            <label class="col-md-6">{{ __('playzo.'.$field) }}
                <input type="number" min="1" required class="form-control" name="{{ $field }}" @readonly($game->originalSlug() && $field === 'max_score') value="{{ old($field, $game->$field) }}">
            </label>
        @endforeach
        <label class="col-12">
            <input type="hidden" name="signed_scores" value="0">
            <input type="checkbox" name="signed_scores" value="1" @disabled($game->catalog_key) @checked(old('signed_scores', $game->signed_scores))>
            {{ __('playzo.signed') }}
        </label>
        @if($game->signed_scores && !$game->developer_id)
            <details class="col-12"><summary>{{ __('playzo.key') }}</summary><code>{{ $game->signing_key }}</code></details>
        @endif
        <label class="col-md-4">{{ __('playzo.status') }}
            <select class="form-select" name="status">
                @foreach(['pending','published','rejected','archived'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $game->status) === $status)>{{ __('playzo.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-8">{{ __('playzo.review_note') }}
            <input class="form-control" name="review_note" value="{{ old('review_note', $game->review_note) }}">
        </label>
    </div>
    <div class="mt-4">
        <button class="btn btn-primary">{{ __('messages.Save') }}</button>
        <a class="btn btn-light" href="{{ route('admin.games.index') }}">{{ __('messages.Cancel') }}</a>
    </div>
</form>
@endsection
