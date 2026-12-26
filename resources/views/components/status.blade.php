@props(['tone' => null])
<span {{ $attributes->class(['status', "status-$tone" => $tone]) }}>{{ $slot }}</span>
