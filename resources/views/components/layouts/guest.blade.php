@props(['title'])
<x-layouts.base :title="$title" class="bg-white">
    <div class="lg:grid lg:min-h-screen lg:grid-cols-2">
        <div class="relative h-44 overflow-hidden bg-navy text-white lg:h-auto">
            <x-photo name="life-2" eager class="absolute inset-0 size-full object-[50%_22%]"><x-drawing.courtyard class="absolute inset-0 size-full p-8" /></x-photo>
            <div class="absolute inset-x-0 bottom-0 bg-navy-deep/85 px-5 py-4 lg:px-10 lg:py-8"><p class="font-title text-xl lg:text-4xl">L’école, sur votre téléphone</p><p class="mt-2 max-w-md max-lg:hidden">Notes, emploi du temps, absences et frais, au même endroit pour les étudiants, les parents et le personnel.</p></div>
        </div>
        <main id="content" class="mx-auto flex w-full max-w-lg flex-col justify-center px-5 py-8 lg:py-12">
            <a href="/" class="mb-6 inline-flex min-h-11 items-center gap-3 self-start font-title text-2xl text-navy no-underline"><span class="tile"><x-icon name="school" class="size-6" /></span>SmartCampus</a>
            <h1 class="mb-4 text-3xl">{{ $title }}</h1>
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
