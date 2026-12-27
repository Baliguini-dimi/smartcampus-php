@props(['title', 'back' => null])
@php($items = \App\Support\Navigation::for(auth()->user()))
<x-layouts.base :title="$title">
    @if (config('app.demo'))
        <p class="bg-amber px-4 py-2 text-center text-sm font-bold text-navy no-print">Démonstration : école et données fictives. Les changements sont effacés régulièrement.</p>
    @endif
    <div x-data="menu" class="md:grid md:min-h-screen md:grid-cols-[15rem_1fr]" @keydown.escape.window="open = false">
        <nav aria-label="Menu principal" class="bg-navy-deep text-white no-print max-md:fixed max-md:inset-0 max-md:z-40 max-md:overflow-y-auto max-md:pb-24" :class="open || 'max-md:hidden'">
            <div class="flex items-center justify-between gap-3 px-5 py-5">
                <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center gap-3 font-title text-xl text-white no-underline"><x-logo small class="h-8" />{{ isset($school) ? $school->short_name : 'SmartCampus' }}</a>
                <button type="button" class="min-h-11 px-2 underline md:hidden" @click="open = false">Fermer</button>
            </div>
            <ul class="px-3">
                @foreach ($items as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" @if ($item['active']) aria-current="page" @endif
                           class="flex min-h-11 items-center gap-3 rounded-sm px-3 no-underline {{ $item['active'] ? 'bg-accent font-bold text-navy' : 'text-white hover:bg-navy' }}">
                            <x-icon :name="$item['icon']" />{{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6 border-t border-navy-light px-5 py-4 text-sm">
                <p class="font-bold">{{ auth()->user()->name }}</p>
                <p>{{ auth()->user()->role->label() }}</p>
                <a href="{{ route('profile.edit') }}" class="mt-2 flex min-h-11 items-center text-white">Mon profil</a>
                <form method="post" action="{{ route('logout') }}" data-logout>@csrf<button class="min-h-11 underline">Se déconnecter</button></form>
            </div>
        </nav>

        <main id="content" class="min-w-0 px-4 pb-28 pt-5 md:px-8 md:pb-12 md:pt-8">
            @isset($banner){{ $banner }}@else
            <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    @if ($back)<a href="{{ $back }}" class="inline-flex min-h-11 items-center text-sm font-bold no-print">← Retour</a>@endif
                    <h1 class="text-2xl md:text-3xl">{{ $title }}</h1>
                </div>
                @isset($actions)<div class="flex flex-wrap gap-2 no-print">{{ $actions }}</div>@endisset
            </header>
            @endisset
            <x-flash />
            @if (auth()->user()->hasPermission(\App\Enums\Permission::ManageBilling) && ! request()->routeIs('billing.*') && auth()->user()->school)<x-subscription-notice :school="auth()->user()->school" />@endif
            {{ $slot }}
        </main>

        <nav aria-label="Accès rapide" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t-2 border-navy bg-white pb-[env(safe-area-inset-bottom)] no-print md:hidden">
            @foreach (array_slice($items, 0, 4) as $item)
                <a href="{{ route($item['route']) }}" @if ($item['active']) aria-current="page" @endif
                   class="flex min-h-14 flex-col items-center justify-center gap-0.5 border-t-4 px-1 text-center text-xs leading-tight text-navy no-underline {{ $item['active'] ? 'border-amber font-bold' : 'border-transparent' }}">
                    <x-icon :name="$item['icon']" />{{ $item['label'] }}
                </a>
            @endforeach
            <button type="button" @click="open = true" :aria-expanded="open" class="flex min-h-14 flex-col items-center justify-center gap-0.5 border-t-4 border-transparent text-xs text-navy"><x-icon name="menu" />Menu</button>
        </nav>
    </div>
</x-layouts.base>
