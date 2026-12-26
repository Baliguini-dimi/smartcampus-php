<x-layouts.app title="Situation de paiement" :back="route('payments.index')">
    @include('finance.partials.summary')
    @include('finance.partials.history')
</x-layouts.app>
