@props(['title'])
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · SmartCampus</title>@vite('resources/css/app.css')</head>
<body class="bg-navy text-white"><main class="flex min-h-screen flex-col justify-center px-6 md:px-20"><h1 class="text-4xl text-white md:text-5xl">{{ $title }}</h1><p class="mt-4 max-w-lg text-lg">{{ $slot }}</p><a href="/" class="btn btn-accent mt-8 self-start">Aller à l’accueil</a></main></body></html>
