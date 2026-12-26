@props(['title'])
<div {{ $attributes->class('border-l-4 border-line px-4 py-3') }}><p class="font-bold">{{ $title }}</p>{{ $slot }}</div>
