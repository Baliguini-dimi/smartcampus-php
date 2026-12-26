<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

/**
 * Turns a Blade view into a PDF. dompdf knows neither flexbox nor grid: lay out with tables.
 * Images and QR codes are embedded as data URIs, nothing is downloaded.
 */
class PdfService
{
    public function render(string $view, array $data, string $paper = 'A4', string $orientation = 'portrait'): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsFontSubsettingEnabled(true);
        $options->setTempDir(sys_get_temp_dir());

        $pdf = new Dompdf($options);
        $pdf->setPaper($paper, $orientation);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    public function response(string $content, string $name): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str($name)->ascii()->slug().'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
