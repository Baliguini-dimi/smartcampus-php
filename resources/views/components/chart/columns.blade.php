@props(['points', 'label', 'unit' => '', 'money' => false])
@php($points = collect($points)->values())
@php($max = max(1, $points->max('value') ?? 1))
@php($format = fn ($value) => $money ? \App\Support\Money::format($value) : number_format($value, 0, ',', ' ').$unit)
<figure {{ $attributes }}>
    <div class="flex h-44 items-end gap-1 border-b-2 border-navy" role="img" aria-label="{{ $label }}. Maximum : {{ $format($points->max('value') ?? 0) }}.">
        @foreach ($points as $point)<span class="min-w-0 flex-1 bg-navy" title="{{ $point['label'] }} : {{ $format($point['value']) }}" style="height: {{ $point['value'] ? max(1, round($point['value'] * 100 / $max, 1)) : 0 }}%"></span>@endforeach
    </div>
    <div class="flex gap-1 pt-1 text-xs" aria-hidden="true">@foreach ($points as $point)<span class="min-w-0 flex-1 truncate text-center">{{ $point['label'] }}</span>@endforeach</div>
    <details class="mt-2"><summary class="min-h-11 py-2 text-sm font-bold underline">Voir les chiffres</summary>
        <table class="table"><caption>{{ $label }}</caption><tbody>@foreach ($points as $point)<tr><th scope="row">{{ $point['label'] }}</th><td class="num">{{ $format($point['value']) }}</td></tr>@endforeach</tbody></table>
    </details>
</figure>
