<?php

namespace App\Services\Finance;

use App\Models\Payment;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Support\CurrentSchool;

class ReceiptService
{
    public function __construct(private PdfService $pdf, private QrCodeService $qr, private CurrentSchool $school) {}

    public function pdf(Payment $payment): string
    {
        return $this->pdf->render('pdf.receipt', $this->data($payment), 'A5');
    }

    /** @return array<string, mixed> */
    public function data(Payment $payment): array
    {
        $payment->loadMissing(['enrolment.student', 'enrolment.level.program', 'enrolment.academicYear', 'enrolment.instalments', 'enrolment.payments', 'receiver']);
        $url = url('/verifier/'.$payment->code);

        return [
            'school' => $this->school->get(),
            'payment' => $payment,
            'words' => AmountInWords::francs($payment->amount),
            // Balance on the day of printing, not on the day of payment.
            'balance' => max(0, $payment->enrolment->balance()),
            'url' => $url,
            'qr' => $this->qr->dataUri($url),
        ];
    }
}
