@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B2B4F">
    <title>{{ $title ? $title.' · ' : '' }}{{ isset($school) ? $school->short_name : config('app.name') }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/brand/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body {{ $attributes }} @isset($school) style="--brand: {{ $school->primary_color }}; --brand-accent: {{ $school->accent_color }}" @endisset>
    <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:bg-white focus:p-3">Aller au contenu</a>
    {{ $slot }}
</body>
</html>
