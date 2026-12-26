<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Finance\CancellationService;
use Illuminate\Http\Request;

class CancellationController extends Controller
{
    public function store(Request $request, Payment $payment, CancellationService $cancellations)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:200']], [], ['reason' => 'motif']);

        $cancellations->request($payment, $request->user(), $data['reason']);

        return redirect()->route('payments.show', $payment)->with('success', 'Demande envoyée. Une autre personne doit la confirmer.');
    }

    public function decide(Request $request, Payment $payment, CancellationService $cancellations)
    {
        $data = $request->validate(['decision' => ['required', 'in:confirm,refuse']]);
        $confirmed = $data['decision'] === 'confirm';

        $confirmed
            ? $cancellations->confirm($payment, $request->user())
            : $cancellations->refuse($payment, $request->user());

        return redirect()->route('payments.show', $payment)->with('success', $confirmed ? 'Reçu annulé.' : 'Annulation refusée.');
    }
}
