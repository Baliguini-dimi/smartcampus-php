@if ($payment->cancelled_at)
    <x-status tone="bad">Annulé</x-status>
@elseif ($payment->cancel_requested_at)
    <x-status tone="warn">Annulation demandée</x-status>
@else
    <x-status tone="good">Valide</x-status>
@endif
