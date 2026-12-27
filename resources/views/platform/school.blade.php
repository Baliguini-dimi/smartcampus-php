<x-layouts.app :title="$record->name" :back="route('platform.schools.index')">
    @if (session('password'))<div class="mb-6 border-2 border-navy p-4"><p class="font-bold">Mot de passe provisoire de la direction, affiché une seule fois :</p><p class="mt-2 text-xl font-bold break-all">{{ session('password') }}</p></div>@endif
    @unless ($record->is_verified)
        <section class="sheet mb-6"><h2>École à vérifier</h2>
            <p>Créée le {{ $record->created_at->format('d/m/Y') }}{{ $record->city ? ', '.$record->city : '' }}. Elle a été ouverte en ligne ou a changé de nom : sa page publique est fermée. Appelez l’école au numéro que vous trouvez vous-même, pas seulement à celui-ci.</p>
            @if ($contact)<dl class="mt-3 space-y-2"><div><dt class="text-sm">Direction</dt><dd class="font-bold">{{ $contact->name }}</dd></div><div><dt class="text-sm">E-mail</dt><dd class="font-bold break-all">{{ $contact->email }}</dd></div><div><dt class="text-sm">Téléphone</dt><dd class="font-bold">{{ $contact->phone ?? 'Non renseigné' }}</dd></div></dl>@endif
            @if ($canManage)<form method="post" action="{{ route('platform.schools.verify', $record) }}" class="mt-4" data-confirm="Valider cette école ? Sa page publique et ses préinscriptions seront ouvertes.">@csrf<button class="btn btn-main">Valider l’école</button></form>@endif
        </section>
    @endunless
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet"><h2>Situation</h2><dl class="space-y-2">@foreach ($figures as $label => $value)<div class="flex justify-between gap-4"><dt>{{ $label }}</dt><dd class="num font-bold">{{ $value }}</dd></div>@endforeach</dl>
            <p class="hint">Le contenu des dossiers, des notes et des paiements reste réservé à l’école.</p></section>
        <section class="sheet"><h2>Abonnement</h2>
            @if ($record->isOnTrial())<p class="mb-3"><x-status tone="info">Essai gratuit</x-status></p>@endif
            @if ($canManage)
                <form method="post" action="{{ route('platform.schools.update', $record) }}" class="space-y-4">@csrf @method('put')
                    <x-field name="subscription_expires_on" label="Fin de l’abonnement" type="date" :value="$record->subscription_expires_on?->toDateString()" required />
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_active" value="1" class="size-5 accent-navy" @checked($record->is_active)>École ouverte</label>
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_pilot" value="1" class="size-5 accent-navy" @checked($record->is_pilot)>École pilote, tarif réduit la première année</label>
                    <button class="btn btn-main">Enregistrer</button>
                </form>
            @else<p>Jusqu’au {{ $record->subscription_expires_on?->format('d/m/Y') ?? 'non fixé' }}. Seule l’administration peut le modifier.</p>@endif
        </section>
        <section class="sheet lg:col-span-2"><h2>Factures</h2>
            @forelse ($invoices as $invoice)
                <div class="border-b border-line py-3">
                    <p class="flex flex-wrap items-center gap-x-4 gap-y-1"><strong>{{ $invoice->number }}</strong><span>{{ $invoice->issued_on->format('d/m/Y') }}</span><span class="num">{{ \App\Support\Money::format($invoice->total) }}</span><span>{{ $invoice->billed_students }} étudiants facturés</span>@include('billing.state')</p>
                    @foreach ($invoice->payments->where('status', '!=', \App\Enums\SubscriptionPaymentStatus::Pending) as $payment)
                        <p class="mt-1 text-sm">{{ $payment->paid_at->format('d/m/Y') }} · {{ $payment->method->label() }} · {{ \App\Support\Money::format($payment->amount) }} · {{ $payment->provider_reference }} @if ($payment->status === \App\Enums\SubscriptionPaymentStatus::ToReview)<x-status tone="bad">À vérifier ou rembourser</x-status>@endif</p>
                    @endforeach
                    @if ($canManage && $position = $invoice->nextPosition())
                        <details class="mt-2" @if ($errors->hasAny('method', 'reference', 'paid_on')) open @endif><summary class="flex min-h-11 items-center underline">Enregistrer un virement ou des espèces</summary>
                            <form method="post" action="{{ route('platform.invoices.settle', [$record, $invoice->id]) }}" class="mt-3 grid items-end gap-4 md:grid-cols-4" data-confirm="Enregistrer ce paiement ? L’accès de l’école sera prolongé.">@csrf
                                <x-field name="method" label="Moyen" :options="\App\Enums\SubscriptionMethod::manual()" required /><x-field name="reference" label="Référence" maxlength="80" required /><x-field name="paid_on" label="Reçu le" type="date" :value="today()->toDateString()" required />
                                <button class="btn btn-main">{{ \App\Support\Money::format($invoice->amounts()[$position]) }} reçus</button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty<p>Aucune facture.</p>@endforelse
        </section>
        <section class="sheet lg:col-span-2"><h2>Actions de la plateforme</h2><ul class="space-y-2">@foreach ($activity as $line)<li><span class="num">{{ $line->created_at->format('d/m/Y H:i') }}</span> · {{ $line->user_name ?? 'Inscription en ligne' }} · {{ $line->description }}</li>@endforeach</ul></section>
    </div>
</x-layouts.app>
