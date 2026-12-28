<div class="card table-responsive mb-3">
<table class="table align-middle stats-table">
    <thead><tr>
        <th>{{ __($genre ? 'playzo.category' : 'playzo.name') }}</th>
        @if(!$player)<th>{{ __('activity.audience') }}</th>@endif
        <th>{{ __('activity.rounds') }}</th>
        <th>{{ __('activity.duration') }}</th>
        <th>{{ __('activity.distribution') }}</th>
        <th>{{ __('activity.average') }}</th>
        @if(!$player)<th>{{ __('activity.repeaters') }} · {{ __('activity.returnRate') }}</th>@endif
        @if($player && !$genre)<th>{{ __('activity.best') }}</th>@endif
        <th>{{ __('activity.favorites') }}</th><th>{{ __('activity.rating') }}</th><th>{{ __('activity.shares') }}</th>
        <th>{{ __('activity.last_play') }}</th>
    </tr></thead>
    <tbody>
    @forelse($items as $row)
        @php
            $label = app()->isLocale('ar') ? $row->arabic : $row->category;
            $pct = round(100 * $row->duration / max(1, $summary->duration), 1);
        @endphp
        <tr>
            <td>
                @if($genre)
                    <a class="fw-bold" href="{{ request()->fullUrlWithQuery(['category'=>$row->category_id,'games'=>null,'history'=>null]) }}">{{ $label }}</a>
                @else
                    <strong><bdi>{{ $row->name }}</bdi></strong><div class="small text-muted">{{ $label }}</div>
                @endif
            </td>
            @if(!$player)<td>{{ number_format($row->audience) }}</td>@endif
            <td>{{ number_format($row->rounds) }}</td>
            <td><bdi>{{ App\Services\Players\ActivityReport::clock($row->duration) }}</bdi></td>
            <td><bdi>{{ $pct }}%</bdi><div class="share-track"><div style="width:{{ $pct }}%"></div></div></td>
            <td><bdi>{{ App\Services\Players\ActivityReport::clock($row->average) }}</bdi></td>
            @if(!$player)<td>{{ $row->repeaters }} · <bdi>{{ round(100*$row->repeaters/$row->audience,1) }}%</bdi></td>@endif
            @if($player && !$genre)<td>{{ $row->best ?? '—' }}</td>@endif
            <td>{{ $row->favorites ?? 0 }}</td><td>{{ $row->votes ? number_format($row->rating,1).' ★ ('.$row->votes.')' : '—' }}</td>
            <td>{{ $row->shares ?? 0 }}</td>
            <td><bdi>{{ $row->last_play }}</bdi></td>
        </tr>
    @empty
        <tr><td colspan="11" class="text-center p-4">{{ __('activity.noactivity') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
