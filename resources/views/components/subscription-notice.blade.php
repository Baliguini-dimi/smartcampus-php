{{-- Tells the direction that the trial or the subscription is about to end. --}}
@props(['school'])
@php($days = $school->subscription_expires_on ? (int) today()->diffInDays($school->subscription_expires_on) : null)
@if ($days !== null && ($school->isOnTrial() || $days <= 15))
    <p class="mb-5 border-l-4 px-4 py-3 bg-mist no-print {{ $days < 0 ? 'border-bad' : 'border-amber' }}">
        @if ($school->isExpired())<strong>L’abonnement est terminé.</strong> Les données restent lisibles, mais plus rien ne peut être modifié.
        @elseif ($school->isInGrace())<strong>L’abonnement est terminé depuis le {{ $school->subscription_expires_on->format('d/m/Y') }}.</strong> L’école passera en lecture seule le {{ $school->readOnlyFrom()->format('d/m/Y') }}.
        @elseif ($school->isOnTrial())<strong>Essai gratuit jusqu’au {{ $school->subscription_expires_on->format('d/m/Y') }}.</strong> {{ $days === 0 ? 'C’est le dernier jour.' : ($days === 1 ? 'Il reste 1 jour.' : "Il reste $days jours.") }}
        @else<strong>L’abonnement se termine le {{ $school->subscription_expires_on->format('d/m/Y') }}.</strong>@endif
        <a href="{{ route('billing.index') }}" class="inline-flex min-h-11 items-center font-bold">Voir l’abonnement</a>
    </p>
@endif
