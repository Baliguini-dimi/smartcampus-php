@props(['name'])
@php($paths = [
    'home' => 'M3 11 12 4l9 7M6 9.5V20h12V9.5', 'pen' => 'M4 20l1-4L16 5l3 3L8 19l-4 1M13 8l3 3', 'check' => 'M4 5h16v15H4zM8 12l3 3 5-6',
    'cash' => 'M3 7h18v10H3zM12 10v4M6 10v4M18 10v4', 'people' => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6M3 20c0-4 3-6 6-6s6 2 6 6M16 6a3 3 0 0 1 0 5M18 14c2 1 3 3 3 6',
    'stamp' => 'M9 4h6l-1 8h4v4H6v-4h4L9 4M5 20h14', 'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4', 'scale' => 'M12 4v16M7 20h10M5 7h14M5 7l-2 6h5L5 7M19 7l-3 6h5l-2-6',
    'inbox' => 'M4 5h16v14H4zM4 14h5l1 2h4l1-2h5', 'book' => 'M12 6c-2-2-5-2-8-2v14c3 0 6 0 8 2 2-2 5-2 8-2V4c-3 0-6 0-8 2M12 6v14', 'alert' => 'M12 4 3 20h18L12 4M12 10v5M12 17.5v.5',
    'drawer' => 'M4 9h16v11H4zM7 9V4h10v5M10 14h4', 'file' => 'M6 3h9l4 4v14H6zM9 12h6M9 16h6', 'megaphone' => 'M4 10v5h4l9 4V6L8 10H4M8 15l1 5h2l-1-4',
    'message' => 'M4 5h16v11H10l-5 4v-4H4z', 'gear' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4', 'list' => 'M8 6h12M8 12h12M8 18h12M4 6h.5M4 12h.5M4 18h.5',
    'school' => 'M3 10 12 5l9 5M5 10v9h14v-9M10 19v-5h4v5M12 5V2h4', 'menu' => 'M4 7h16M4 12h16M4 17h10', 'phone' => 'M6 3h4l1 5-2 1c1 3 3 5 6 6l1-2 5 1v4c-8 2-17-7-15-15',
])
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['file'] }}"/></svg>
