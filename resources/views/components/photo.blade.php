{{-- A photo of public/photos, or the drawing given in the slot when the file is not there. --}}
@props(['name', 'alt' => '', 'eager' => false])
@php($file = public_path("photos/$name.webp"))
@if (is_file($file) && $size = getimagesize($file))
    <img {{ $attributes->class('object-cover') }} src="/photos/{{ $name }}.webp?v={{ filemtime($file) }}" width="{{ $size[0] }}" height="{{ $size[1] }}" alt="{{ $alt }}" @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
@else
    {{ $slot }}
@endif
