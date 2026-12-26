<x-layouts.app title="Mes documents">
    <x-demo-note route="record.certificate" />
    <form method="post" action="{{ route('record.certificate') }}" class="mb-5">@csrf
        <button class="btn btn-main">Demander mon certificat de scolarité</button>
    </form>
    @include('record.partials.documents')
</x-layouts.app>
