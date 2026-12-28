@extends('admin.layouts.app')
@section('title', __('notices.heading'))
@push('styles')
<style>
.pz-summary{border-radius:22px;background:linear-gradient(120deg,#141635,#42288a);color:#fff;padding:24px}
.pz-summary h2{color:white;font-weight:750}.pz-summary i{color:#c2fc58}
.pz-summary small{color:#ded8fa}.pz-summary strong{color:#c2fc58;font-size:23px}
.pz-compose label:not(.form-check-label){display:block;font-weight:600;font-size:.91rem}
.pz-compose .form-control,.pz-compose .form-select{margin-top:7px;font-weight:400}
.pz-preview{background:linear-gradient(120deg,#1d1743,#382967);padding:16px;border-radius:20px;color:white}
.pz-preview small{color:#c2fc58;letter-spacing:.06em}
.pz-preview #preview-body,.pz-preview #preview-title,.pz-message{overflow-wrap:anywhere;white-space:pre-wrap}
.pz-preview #preview-body{color:#e2ddf9;font-size:14px}
.pz-stat th{white-space:nowrap;font-size:13px}.pz-stat td{min-width:68px;font-variant-numeric:tabular-nums}
.pz-message{min-width:200px;max-width:355px}.pz-compose h5{font-weight:700}
</style>
@endpush
@section('content')
@php
    $audience = old('audience', $selected ? 'player' : 'all');
    $last = $settings->last_tick ? \Illuminate\Support\Carbon::parse($settings->last_tick)->tz($zone) : null;
@endphp
<div class="pz-summary d-flex gap-3 flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h2 class="mb-2"><i class="bi bi-bell-fill"></i> {{ __('notices.heading') }}</h2>
        <small><i class="bi bi-{{ $ready ? 'check-circle' : 'exclamation-triangle' }}"></i> {{ __('notices.'.($ready?'ready':'missing')) }}</small>
    </div>
    <div><small class="d-block">{{ __('notices.devices') }}</small><strong>{{ number_format($devices) }}</strong></div>
    <div><small class="d-block">{{ __('notices.last') }} · {{ $zone }}</small>
        <bdi>{{ $last ? $last->format('Y-m-d H:i') : __('notices.waiting') }}</bdi>
    </div>
</div>
@if(!$last || $last->lt(now()->subMinutes(3)))<div class="alert alert-warning">{{ __('notices.scheduler') }}</div>@endif
<div class="row g-4 pz-compose">
    <div class="col-xl-7">
        <form method="post" action="{{ route('admin.notifications.store') }}" class="card p-4" id="compose">
            @csrf
            <input type="hidden" name="key" value="{{ old('key', \Illuminate\Support\Str::uuid()) }}">
            <h5 class="mb-3">{{ __('notices.compose') }}</h5>
            <div class="row g-3">
                <label class="col-md-6">{{ __('notices.audience') }}
                    <select class="form-select" name="audience" id="audience">
                        @foreach(['all','player','country'] as $key)
                            <option value="{{ $key }}" @selected($key===$audience)>{{ __('notices.'.$key) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-md-6">{{ __('notices.game') }}
                    <select class="form-select" name="game_id">
                        <option value="">{{ __('notices.general') }}</option>
                        @foreach($games as $game)<option value="{{ $game->id }}" @selected(old('game_id')==$game->id)>{{ $game->name }}</option>@endforeach
                    </select>
                </label>
                <label data-target="player">{{ __('notices.id') }}<input type="number" name="player_id" min="1" dir="ltr" class="form-control" value="{{ old('player_id',$selected) }}"></label>
                <label data-target="country">{{ __('notices.code') }}<input dir="ltr" name="country" pattern="[a-zA-Z]{2}" maxlength="2" value="{{ old('country') }}" class="form-control text-uppercase"></label>
                <label>{{ __('notices.title') }}<input class="form-control" dir="auto" maxlength="96" required name="title" value="{{ old('title') }}"></label>
                <label>{{ __('notices.body') }}<textarea dir="auto" name="body" required class="form-control" rows="3" maxlength="400">{{ old('body') }}</textarea></label>
                <details @if(old('title_en') || old('body_en')) open @endif>
                    <summary>{{ __('notices.english') }}</summary>
                    <label class="mt-3">{{ __('notices.title') }}<input class="form-control" dir="ltr" maxlength="96" name="title_en" value="{{ old('title_en') }}"></label>
                    <label class="mt-3">{{ __('notices.body') }}<textarea dir="ltr" name="body_en" class="form-control" rows="2" maxlength="400">{{ old('body_en') }}</textarea></label>
                </details>
                <div>
                    <label>{{ __('notices.scheduled') }} · {{ $zone }}<input class="form-control" type="datetime-local" name="scheduled" value="{{old('scheduled')}}"></label>
                    <small class="text-muted">{{ __('notices.soon') }}</small>
                </div>
                <div class="d-flex align-items-center gap-2"><input class="form-check-input m-0" type="checkbox" id="confirmed" required name="confirmed" value="1"><label for="confirmed" class="form-check-label">{{ __('notices.confirm') }}</label></div>
                <div><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> {{ __('notices.send') }}</button></div>
            </div>
        </form>
    </div>
    <div class="col-xl-5">
        <div class="pz-preview mb-4">
            <small class="d-flex gap-2 align-items-center"><img src="{{asset('assets/playzo/mark.png')}}" width="28" height="28" alt=""> Playzo · {{ __('notices.preview') }}</small>
            <div dir="auto" class="mt-3 mb-1 fw-bold" id="preview-title">{{ __('notices.titleHint') }}</div>
            <div dir="auto" id="preview-body">{{ __('notices.bodyHint') }}</div>
        </div>
        <form method="post" action="{{route('admin.notifications.schedule')}}" class="card p-4">
            @csrf @method('PUT')
            <h5><i class="bi bi-calendar2-check"></i> {{ __('notices.automatic') }}</h5>
            <small class="text-muted">{{ __('notices.automaticNote') }}</small>
            <div class="row g-3 mt-1">
                <label>{{ __('notices.cadence') }}
                    <select class="form-select" name="cadence" id="cadence">
                        @foreach(['daily','weekly','off'] as $value)<option value="{{ $value }}" @selected($settings->cadence===$value)>{{ __('notices.'.$value) }}</option>@endforeach
                    </select>
                </label>
                <label id="week">{{ __('notices.day') }}
                    <select name="weekday" class="form-select">
                        @foreach(__('notices.days') as $n=>$label)<option value="{{ $n }}" @selected($settings->weekday==$n)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label>{{ __('notices.time') }} · {{ $zone }}<input type="time" required class="form-control" dir="ltr" name="send_time" value="{{ $settings->send_time }}"></label>
                <div><button class="btn btn-outline-primary">{{ __('notices.save') }}</button></div>
            </div>
        </form>
    </div>
</div>
<h4 class="mt-4">{{ __('notices.history') }}</h4>
<p class="text-muted small">{{ __('notices.note') }}</p>
<div class="card table-responsive mb-3">
<table class="table align-middle mb-0 pz-stat">
    <thead><tr>@foreach(['title','audience','scheduled','inbox','ok','queue','failure','skipped'] as $key)<th>{{__('notices.'.$key)}}</th>@endforeach<th></th></tr></thead>
    <tbody>
    @forelse($history as $item)
        @php
            $counts=$stats[$item->id]??[];
            $summary=$inbox[$item->id]??null;
        @endphp
        <tr>
            <td><div class="pz-message" dir="auto"><strong>{{ $item->title }}</strong></div><small>{{ __('notices.'.$item->source) }} · #{{ $item->id }}</small></td>
            <td>{{ __('notices.'.$item->audience) }} {{ $item->country ?? $item->player_id }}</td>
            <td><bdi>{{$item->send_at->tz($zone)->format('Y-m-d H:i')}}</bdi></td>
            <td><bdi>{{ $summary?->opened??0 }} / {{ $summary?->recipients??0 }}</bdi></td>
            <td class="text-success">{{ $counts['sent']??0 }}</td>
            <td>{{ ($counts['pending']??0)+($counts['sending']??0) }}</td>
            <td class="text-danger">{{ $counts['failed']??0 }}</td><td>{{ $counts['skipped']??0 }}</td>
            <td>
                @if($item->cancelled_at) {{ __('notices.cancelled') }}
                @elseif($item->published_at) {{ __('notices.published') }}
                @else
                <form method="post" action="{{ route('admin.notifications.cancel',$item) }}">
                    @method('DELETE') @csrf
                    <button class="btn btn-outline-danger btn-sm text-nowrap">{{ __('notices.cancel') }}</button>
                </form>
                @endif
            </td>
        </tr>
    @empty<tr><td colspan="9" class="p-4">{{ __('notices.empty') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $history->links() }}
@endsection
@push('scripts')
<script>
(() => {
    const form=document.getElementById('compose');
    const cadence=document.getElementById('cadence');
    const update=()=>{
        for (const area of form.querySelectorAll('[data-target]')) {
            const active=area.dataset.target===form.elements.audience.value;
            area.hidden=!active;
            const field=area.querySelector('input');
            field.disabled=!active;
            field.required=active;
        }
        document.getElementById('week').hidden=cadence.value!=='weekly';
    };
    form.elements.audience.addEventListener('change',update);
    cadence.addEventListener('change',update);
    update();
    for(const key of ['title','body']) {
        const area=document.getElementById('preview-'+key);
        const initial=area.textContent;
        const preview=()=>area.textContent=form.elements[key].value.trim()||initial;
        form.elements[key].addEventListener('input',preview);
        preview();
    }
    form.addEventListener('submit',()=>form.querySelector('button[type=submit]').disabled=true);
})();
</script>
@endpush
