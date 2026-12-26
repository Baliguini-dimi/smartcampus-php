<?php

namespace App\Services\Finance;

use App\Models\Payment;
use Illuminate\Support\Carbon;

/** CSV for a spreadsheet: semicolon, UTF-8 with BOM, no cell can be read as a formula. */
class PaymentExport
{
    private const HEADER = [
        'Reçu', 'Date', 'Matricule', 'Nom', 'Prénoms', 'Montant du reçu', 'Montant retenu', 'Moyen', 'Référence', 'Encaissé par', 'État',
    ];

    public function csv(Carbon $from, Carbon $to): string
    {
        $file = fopen('php://temp', 'r+');
        fwrite($file, "\u{FEFF}");
        $this->write($file, self::HEADER);

        Payment::with(['enrolment.student', 'receiver'])
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->lazyById(500, 'id')
            ->each(function (Payment $payment) use ($file) {
                $student = $payment->enrolment->student;
                $cancelled = $payment->cancelled_at !== null;
                $this->write($file, [
                    $payment->receipt_number, $payment->paid_at->format('d/m/Y H:i'), $student->matricule,
                    $student->last_name, $student->first_names, $payment->amount, $cancelled ? 0 : $payment->amount,
                    $payment->method->label(), $payment->reference, $payment->receiver->name, $cancelled ? 'Annulé' : 'Valide',
                ]);
            });

        rewind($file);
        $content = stream_get_contents($file);
        fclose($file);

        return $content;
    }

    public function neutralise(string $cell): string
    {
        return preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u', $cell) ? "'".$cell : $cell;
    }

    private function write($file, array $row): void
    {
        $cells = array_map(fn ($cell) => is_int($cell) ? $cell : $this->neutralise((string) $cell), $row);
        fputcsv($file, $cells, ';', '"', '');
    }
}
