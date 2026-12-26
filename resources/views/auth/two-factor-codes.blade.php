<x-layouts.guest title="Vos codes de secours">
    <p>Chacun sert une seule fois, si vous perdez votre téléphone. Notez-les maintenant : ils ne seront plus affichés.</p>
    <ul class="my-5 grid grid-cols-2 gap-2 border-2 border-navy p-4 font-bold">@foreach ($codes as $code)<li>{{ $code }}</li>@endforeach</ul>
    <a class="btn btn-main w-full" href="{{ route('dashboard') }}">C’est noté, continuer</a>
</x-layouts.guest>
