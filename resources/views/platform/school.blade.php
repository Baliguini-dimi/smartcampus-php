<x-layouts.app :title="$record->name" :back="route('platform.schools.index')">
    @if (session('password'))<div class="mb-6 border-2 border-navy p-4"><p class="font-bold">Mot de passe provisoire de la direction, affiché une seule fois :</p><p class="mt-2 text-xl font-bold break-all">{{ session('password') }}</p></div>@endif
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet"><h2>Situation</h2><dl class="space-y-2">@foreach ($figures as $label => $value)<div class="flex justify-between gap-4"><dt>{{ $label }}</dt><dd class="num font-bold">{{ $value }}</dd></div>@endforeach</dl>
            <p class="hint">Le contenu des dossiers, des notes et des paiements reste réservé à l’école.</p></section>
        <section class="sheet"><h2>Abonnement</h2>
            @if ($canManage)
                <form method="post" action="{{ route('platform.schools.update', $record) }}" class="space-y-4">@csrf @method('put')
                    <x-field name="subscription_expires_on" label="Fin de l’abonnement" type="date" :value="$record->subscription_expires_on?->toDateString()" required />
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_active" value="1" class="size-5 accent-navy" @checked($record->is_active)>École ouverte</label>
                    <button class="btn btn-main">Enregistrer</button>
                </form>
            @else<p>Jusqu’au {{ $record->subscription_expires_on?->format('d/m/Y') ?? 'non fixé' }}. Seule l’administration peut le modifier.</p>@endif
        </section>
        <section class="sheet lg:col-span-2"><h2>Actions de la plateforme</h2><ul class="space-y-2">@foreach ($activity as $line)<li><span class="num">{{ $line->created_at->format('d/m/Y H:i') }}</span> · {{ $line->user_name }} · {{ $line->description }}</li>@endforeach</ul></section>
    </div>
</x-layouts.app>
