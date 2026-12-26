<?php

namespace Tests\Feature\Finance;

use App\Enums\PaymentMethod;
use App\Services\Finance\AmountInWords;
use App\Services\Finance\PaymentExport;
use App\Services\Finance\ReceiptService;
use PHPUnit\Framework\Attributes\DataProvider;

class DocumentTest extends FinanceTestCase
{
    #[DataProvider('amounts')]
    public function test_amounts_are_written_in_french(int $amount, string $expected): void
    {
        $this->assertSame($expected, AmountInWords::convert($amount));
    }

    public static function amounts(): array
    {
        return [
            [0, 'zéro'], [1, 'un'], [17, 'dix-sept'], [21, 'vingt et un'], [61, 'soixante et un'], [70, 'soixante-dix'],
            [71, 'soixante et onze'], [77, 'soixante-dix-sept'], [80, 'quatre-vingts'], [81, 'quatre-vingt-un'],
            [91, 'quatre-vingt-onze'], [99, 'quatre-vingt-dix-neuf'], [100, 'cent'], [101, 'cent un'], [200, 'deux cents'],
            [201, 'deux cent un'], [280, 'deux cent quatre-vingts'], [1000, 'mille'], [1001, 'mille un'], [2000, 'deux mille'],
            [80000, 'quatre-vingt mille'], [200000, 'deux cent mille'], [1_000_000, 'un million'],
            [1_200_000, 'un million deux cent mille'], [80_000_000, 'quatre-vingts millions'],
            [200_000_000, 'deux cents millions'], [2_000_000_000, 'deux milliards'],
        ];
    }

    public function test_francs_takes_de_after_a_round_million(): void
    {
        $this->assertSame('un franc CFA', AmountInWords::francs(1));
        $this->assertSame('mille francs CFA', AmountInWords::francs(1000));
        $this->assertSame('un million de francs CFA', AmountInWords::francs(1_000_000));
        $this->assertSame('un million deux cent mille francs CFA', AmountInWords::francs(1_200_000));
    }

    public function test_the_receipt_is_a_pdf_with_its_verification_address(): void
    {
        $payment = $this->pay(80000, reference: 'WV-42');

        $response = $this->enter($this->accountant)->get(route('payments.receipt', $payment));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = $this->html($payment);
        foreach (['KOUASSI Awa Marie', $this->student->matricule, 'Quatre-vingt mille francs CFA', 'WV-42', url('/verifier/'.$payment->code), '220'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('ANNULÉ', $html);
    }

    public function test_a_cancelled_receipt_says_so(): void
    {
        $payment = $this->pay();
        $this->inSchool($this->school, fn () => $payment->forceFill(['cancelled_at' => now()])->save());

        $this->assertStringContainsString('ANNULÉ', $this->html($payment));
    }

    public function test_the_export_is_safe_for_a_spreadsheet(): void
    {
        $this->inSchool($this->school, fn () => $this->student->update(['last_name' => '=HYPERLINK("x")', 'first_names' => '@SUM(A1)']));
        $this->pay(1000, reference: '+225');
        $this->pay(2000, PaymentMethod::Mtn, '-1+1');
        $today = today()->toDateString();

        $response = $this->enter($this->director)->get(route('payments.export', ['from' => $today, 'to' => $today]));

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->getContent();
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $lines = array_map(fn ($line) => str_getcsv($line, ';', '"', ''), array_filter(explode("\n", substr($csv, 3))));
        $this->assertCount(3, $lines);
        $this->assertSame("'=HYPERLINK(\"x\")", $lines[1][3]);
        $this->assertSame("'@SUM(A1)", $lines[1][4]);
        $this->assertSame("'+225", $lines[1][8]);
        $this->assertSame("'-1+1", $lines[2][8]);
        $this->assertSame("'\tx", app(PaymentExport::class)->neutralise("\tx"));
    }

    public function test_the_export_keeps_to_the_period_and_checks_the_dates(): void
    {
        $this->pay(1000, reference: 'OLD');
        $this->travel(5)->days();
        $today = today()->toDateString();
        $this->enter($this->director);

        $this->get(route('payments.export', ['from' => $today, 'to' => $today]))->assertDontSee('OLD');
        $this->get(route('payments.export', ['from' => $today, 'to' => today()->subDay()->toDateString()]))->assertSessionHasErrors('to');
    }

    private function html($payment): string
    {
        return $this->inSchool($this->school, fn () => view('pdf.receipt', app(ReceiptService::class)->data($payment->fresh()))->render());
    }
}
