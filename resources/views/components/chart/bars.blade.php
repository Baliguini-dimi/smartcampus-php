@props(['points', 'unit' => '', 'money' => false])
@php($max = max(1, collect($points)->max('value')))
<ul {{ $attributes->class('space-y-3') }}>
    @foreach ($points as $point)
        <li>
            <div class="flex justify-between gap-3"><span class="min-w-0">{{ $point['label'] }}</span><span class="num font-bold whitespace-nowrap">{{ $money ? \App\Support\Money::format($point['value']) : number_format($point['value'], 0, ',', ' ').$unit }}</span></div>
            <div class="mt-1 h-2 bg-mist" aria-hidden="true"><span class="block h-full bg-navy" style="width: {{ round(max(0, $point['value']) * 100 / $max, 1) }}%"></span></div>
        </li>
    @endforeach
</ul>
