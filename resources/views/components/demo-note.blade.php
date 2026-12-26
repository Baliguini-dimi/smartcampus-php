@props(['route'])
@if (\App\Http\Middleware\ProtectDemo::refuses($route))
    <p class="mb-5 rounded-sm border-l-4 border-amber bg-mist px-4 py-3">Démonstration : ce formulaire se visite, mais il n’enregistre rien.</p>
@endif
