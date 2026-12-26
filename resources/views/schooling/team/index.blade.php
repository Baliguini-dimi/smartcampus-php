<x-layouts.app title="Équipe">
    <x-slot:actions><a href="{{ route('team.create') }}" class="btn btn-main">Nouveau compte</a></x-slot:actions>

    @include('schooling.partials.new-account')

    <table class="table table-stack">
        <caption>Comptes de l’équipe</caption>
        <thead><tr><th>Nom</th><th>Rôle</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
            @foreach ($members as $member)
                <tr>
                    <td data-label="Nom"><a href="{{ route('team.edit', $member->id) }}" class="inline-flex min-h-11 items-center">{{ $member->name }}</a><br><span class="hint break-all">{{ $member->email }}</span></td>
                    <td data-label="Rôle">{{ $member->role->label() }}</td>
                    <td data-label="État"><x-status :tone="$member->is_active ? 'good' : 'bad'">{{ $member->is_active ? 'Actif' : 'Bloqué' }}</x-status></td>
                    <td data-label="Actions">
                        @if (! $member->is(auth()->user()))
                            <form method="post" action="{{ route('team.block', $member->id) }}" data-confirm="{{ $member->is_active ? 'Bloquer' : 'Débloquer' }} le compte de {{ $member->name }} ?">@csrf
                                <input type="hidden" name="active" value="{{ $member->is_active ? 0 : 1 }}">
                                <button class="btn btn-plain">{{ $member->is_active ? 'Bloquer' : 'Débloquer' }}</button>
                            </form>
                            <form method="post" action="{{ route('team.password', $member->id) }}" data-confirm="Créer un nouveau mot de passe pour {{ $member->name }} ? L’ancien ne marchera plus.">@csrf
                                <button class="btn btn-plain">Nouveau mot de passe</button>
                            </form>
                        @else
                            Votre compte
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $members->links() }}
</x-layouts.app>
