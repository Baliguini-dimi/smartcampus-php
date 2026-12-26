<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Finance\PaymentExport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExportController extends Controller
{
    public function __invoke(Request $request, PaymentExport $export)
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [], ['from' => 'date de début', 'to' => 'date de fin']);

        $content = $export->csv(Carbon::parse($data['from']), Carbon::parse($data['to']));
        ActivityLog::record('payment.export', "Export des encaissements du {$data['from']} au {$data['to']}");

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"encaissements-{$data['from']}-{$data['to']}.csv\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
