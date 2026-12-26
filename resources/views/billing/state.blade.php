@php($paid = count($invoice->paidPositions()))
@if ($invoice->cancelled_at)<x-status>Annulée</x-status>
@elseif ($paid === $invoice->instalments)<x-status tone="good">Payée</x-status>
@elseif ($paid)<x-status tone="warn">{{ $paid }} {{ $paid > 1 ? 'tranches payées' : 'tranche payée' }} sur {{ $invoice->instalments }}</x-status>
@else<x-status tone="warn">À payer</x-status>@endif
