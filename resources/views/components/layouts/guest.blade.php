@props(['title'])
<x-layouts.base :title="$title" class="bg-mist">
    <main id="content" class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
        <a href="/" class="mb-6 font-title text-2xl text-navy no-underline">SmartCampus</a>
        <div class="sheet">
            <h1 class="mb-4 text-2xl">{{ $title }}</h1>
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>
