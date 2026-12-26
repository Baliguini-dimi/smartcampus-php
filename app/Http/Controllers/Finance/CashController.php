<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\CashService;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function __construct(private CashService $cash) {}

    public function index(Request $request)
    {
        $session = $this->cash->current($request->user());

        return view('finance.cash', [
            'session' => $session,
            'expected' => $session ? $this->cash->expected($session) : null,
            'history' => $this->cash->history(),
        ]);
    }

    public function open(Request $request)
    {
        $data = $this->validated($request, 'opening_amount', 'fond de caisse');

        $this->cash->open($request->user(), (int) $data['opening_amount']);

        return redirect()->route('cash.index')->with('success', 'Caisse ouverte.');
    }

    public function close(Request $request)
    {
        $data = $this->validated($request, 'counted_amount', 'montant compté', [
            'session_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->cash->close($request->user(), (int) $data['session_id'], (int) $data['counted_amount'], $data['note'] ?? null);

        return redirect()->route('cash.index')->with('success', 'Caisse clôturée.');
    }

    private function validated(Request $request, string $field, string $label, array $rules = []): array
    {
        $request->merge([$field => preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', (string) $request->input($field))]);

        return $request->validate([$field => ['required', 'integer', 'min:0', 'max:1000000000'], ...$rules], [], [$field => $label]);
    }
}
