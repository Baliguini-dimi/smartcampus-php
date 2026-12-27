<?php

namespace Tests\Feature\Billing;

use App\Enums\Role;
use App\Enums\SubscriptionPaymentStatus as Status;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private const KEY = 'sk_test_not_a_real_key';

    private School $school;

    private User $director;

    /** What the fake Paystack answers to a verification. */
    private array $verified = ['status' => 'abandoned'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.provider' => 'paystack', 'services.paystack.secret_key' => self::KEY, 'services.paystack.webhook_secret' => null]);
        Http::preventStrayRequests();
        Http::fake([
            'api.paystack.co/transaction/initialize' => fn () => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']]),
            'api.paystack.co/transaction/verify/*' => fn ($request) => Http::response(['status' => true, 'data' => [
                'id' => crc32($request->url()), 'domain' => 'test', 'reference' => basename($request->url()), 'currency' => 'XOF',
                'channel' => 'mobile_money', 'paid_at' => now()->toIso8601String(), 'amount' => 35000000, ...$this->verified,
            ]]),
        ]);

        $this->school = $this->createSchool();
        $this->school->update(['subscription_expires_on' => today()->addDays(10), 'trial_ends_on' => today()->addDays(10)]);
        $this->director = $this->createMember($this->school, Role::Director);
        $this->enter($this->director);
    }

    private function invoice(int $instalments = 1): SubscriptionInvoice
    {
        $this->post('/espace/abonnement/factures', ['instalments' => $instalments])->assertSessionHasNoErrors();

        return $this->inSchool($this->school, fn () => SubscriptionInvoice::latest('id')->first());
    }

    private function lastPayment(): SubscriptionPayment
    {
        return SubscriptionPayment::withoutGlobalScope('school')->latest('id')->first();
    }

    private function start(SubscriptionInvoice $invoice): SubscriptionPayment
    {
        $this->post("/espace/abonnement/factures/{$invoice->id}/payer")->assertRedirect('https://checkout.paystack.com/abc');

        return $this->lastPayment();
    }

    private function message(string $reference, ?string $signature = null, string $event = 'charge.success'): TestResponse
    {
        $body = json_encode(['event' => $event, 'data' => ['reference' => $reference]]);

        return $this->call('POST', '/paiements/messages', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => $signature ?? hash_hmac('sha512', $body, self::KEY),
        ], content: $body);
    }

    public function test_the_price_follows_the_enrolled_students_with_a_minimum(): void
    {
        $this->createStudent($this->school);
        $this->get('/espace/abonnement')->assertOk()->assertSee('Essai gratuit')->assertSee('minimum');
        $invoice = $this->invoice(3);
        $this->assertSame([1, 100, 2500, 250000, 100000, 350000], [$invoice->students_count, $invoice->billed_students, $invoice->unit_price, $invoice->subscription_amount, $invoice->setup_amount, $invoice->total]);
        $this->assertSame([1 => 183333, 2 => 83333, 3 => 83334], $invoice->amounts());

        config(['billing.minimum_students' => 1]);
        $this->post("/espace/abonnement/factures/{$invoice->id}/annuler");
        $this->createStudent($this->school, 'Traore');
        $this->assertSame([2, 5000], [$this->invoice()->billed_students, $this->inSchool($this->school, fn () => SubscriptionInvoice::latest('id')->value('subscription_amount'))]);
    }

    public function test_a_pilot_school_pays_less_the_first_year_only(): void
    {
        $this->school->update(['is_pilot' => true]);
        $invoice = $this->invoice();
        $this->assertSame(150000 + 100000, $invoice->total);
        $payment = $this->start($invoice);
        $this->verified = ['status' => 'success', 'amount' => 25000000];
        $this->message($payment->reference)->assertOk();

        $this->school->refresh()->update(['subscription_expires_on' => today()->addDays(5)]);
        $this->assertSame([2500, 0, 250000], [($next = $this->invoice())->unit_price, $next->setup_amount, $next->total]);
    }

    public function test_paying_during_the_trial_keeps_its_days(): void
    {
        $payment = $this->start($this->invoice());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/initialize')
            && $request['amount'] === '35000000' && $request['currency'] === 'XOF' && $request->hasHeader('Authorization', 'Bearer '.self::KEY));

        $this->get('/espace/abonnement/retour?reference='.$payment->reference)->assertRedirect('/espace/abonnement');
        $this->assertSame(Status::Pending, $this->lastPayment()->status);

        $this->verified = ['status' => 'success'];
        $this->get('/espace/abonnement/retour?reference='.$payment->reference)->assertSessionHas('success');
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo(today()->addDays(10)->addYear()));
        $this->assertFalse($this->school->fresh()->isOnTrial());
        $this->post('/espace/abonnement/factures', ['instalments' => 1])->assertSessionHasErrors('instalments');
    }

    public function test_an_instalment_opens_four_months_and_repeated_messages_count_once(): void
    {
        $invoice = $this->invoice(3);
        $payment = $this->start($invoice);
        $this->verified = ['status' => 'success', 'amount' => 18333300];
        $this->message($payment->reference)->assertOk();
        $this->message($payment->reference)->assertOk();
        $this->get('/espace/abonnement/retour?reference='.$payment->reference);

        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo(today()->addDays(11)->addMonthsNoOverflow(4)->subDay()));
        $this->assertSame(2, $this->inSchool($this->school, fn () => $invoice->fresh('payments')->nextPosition()));
        $this->get('/espace/abonnement')->assertSee('Payée')->assertDontSee('Annuler la facture');
        $this->post("/espace/abonnement/factures/{$invoice->id}/annuler")->assertSessionHasErrors('invoice');
    }

    public function test_money_that_does_not_match_opens_nothing(): void
    {
        $end = $this->school->fresh()->subscription_expires_on;

        foreach ([['amount' => 100], ['currency' => 'NGN'], ['amount' => 35000050]] as $wrong) {
            $invoice = $this->invoice();
            $payment = $this->start($invoice);
            $this->verified = ['status' => 'success', ...$wrong];
            $this->message($payment->reference)->assertOk();
            $this->assertSame(Status::ToReview, $this->lastPayment()->status);
            $this->verified = ['status' => 'abandoned'];
            $this->post("/espace/abonnement/factures/{$invoice->id}/annuler")->assertSessionHasNoErrors();
        }

        $payment = $this->start($this->invoice());
        $this->verified = ['status' => 'success', 'domain' => 'live'];
        $this->message($payment->reference)->assertOk();
        $this->assertSame(Status::Pending, $this->lastPayment()->status);
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo($end));
    }

    public function test_a_second_payment_or_a_cancelled_invoice_is_set_aside(): void
    {
        $invoice = $this->invoice();
        [$first, $second] = [$this->start($invoice), $this->start($invoice)];
        $this->assertNotSame($first->reference, $second->reference);
        $this->verified = ['status' => 'success'];
        $this->message($first->reference);
        $end = $this->school->fresh()->subscription_expires_on;
        $this->message($second->reference)->assertOk();
        $this->assertSame(Status::ToReview, $this->lastPayment()->status);
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo($end));
    }

    public function test_someone_who_already_paid_is_not_sent_to_pay_again(): void
    {
        $invoice = $this->invoice();
        $this->start($invoice);
        $this->verified = ['status' => 'success'];
        $this->post("/espace/abonnement/factures/{$invoice->id}/payer")->assertRedirect('/espace/abonnement')->assertSessionHas('success');
        $this->assertSame(1, SubscriptionPayment::withoutGlobalScope('school')->count());
    }

    public function test_a_false_message_is_refused(): void
    {
        $payment = $this->start($this->invoice());
        $this->verified = ['status' => 'success'];
        $this->message($payment->reference, 'false')->assertUnauthorized();
        $this->message($payment->reference, '')->assertUnauthorized();
        $this->assertSame(Status::Pending, $this->lastPayment()->status);
        $this->message('SC-unknown')->assertOk();
        $this->message($payment->reference, event: 'charge.failed')->assertOk();
        $this->assertSame(Status::Pending, $this->lastPayment()->status);
    }

    public function test_the_signing_secret_replaces_the_older_header(): void
    {
        config(['services.paystack.webhook_secret' => 'whsec_test']);
        $payment = $this->start($this->invoice());
        $this->message($payment->reference)->assertUnauthorized();
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference]]);
        $send = fn (int $time, string $secret) => $this->call('POST', '/paiements/messages', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYSTACK_SIGNATURE' => "t=$time,v1=whk_old:".str_repeat('0', 128).',v1=whk_new:'.hash_hmac('sha512', "$time.$body", $secret),
        ], content: $body);

        $send(now()->timestamp, 'whsec_other')->assertUnauthorized();
        $send(now()->subMinutes(6)->timestamp, 'whsec_test')->assertUnauthorized();
        $send(now()->timestamp, 'whsec_test')->assertOk();
    }

    public function test_a_silent_provider_is_asked_again_later(): void
    {
        $payment = $this->start($this->invoice());
        $this->verified = ['reference' => 'another'];
        $this->message($payment->reference)->assertStatus(503);
        $this->get('/espace/abonnement/retour?reference='.$payment->reference)->assertSessionHasErrors('payment');
    }

    public function test_a_test_key_is_refused_in_production(): void
    {
        $invoice = $this->invoice();
        $this->app['env'] = 'production';
        $this->message('SC-any')->assertNotFound();
        $this->get('/espace/abonnement')->assertOk()->assertSee('pas encore ouvert');
        $this->app['env'] = 'testing';
        $this->assertSame(0, $this->inSchool($this->school, fn () => $invoice->payments()->count()));
    }

    public function test_a_read_only_school_can_still_pay(): void
    {
        $this->school->update(['subscription_expires_on' => today()->subDays(7), 'trial_ends_on' => null]);
        $this->assertTrue($this->school->isInGrace());
        $this->school->update(['subscription_expires_on' => today()->subDays(8)]);
        $this->assertTrue($this->school->isExpired());
        $this->get('/espace')->assertOk()->assertSee('L’abonnement est terminé.');

        $payment = $this->start($this->invoice());
        $this->verified = ['status' => 'success'];
        $this->message($payment->reference)->assertOk();
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo(today()->addYear()->subDay()));
    }

    public function test_only_the_direction_of_the_school_sees_the_subscription(): void
    {
        $invoice = $this->invoice();
        $payment = $this->start($invoice);
        $this->get("/espace/abonnement/factures/{$invoice->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $other = $this->createSchool('Autre');
        $this->enter($this->createMember($other, Role::Director));
        $this->get("/espace/abonnement/factures/{$invoice->id}")->assertNotFound();
        $this->post("/espace/abonnement/factures/{$invoice->id}/payer")->assertNotFound();
        $this->post("/espace/abonnement/factures/{$invoice->id}/annuler")->assertNotFound();
        $this->get('/espace/abonnement/retour?reference='.$payment->reference)->assertNotFound();

        foreach ([Role::Accountant, Role::Registrar, Role::Teacher, Role::Student] as $role) {
            $this->enter($this->createMember($this->school, $role))->get('/espace/abonnement')->assertForbidden();
        }
    }

    public function test_the_platform_opens_a_trial_and_records_a_transfer(): void
    {
        $administrator = User::factory()->create(['role' => Role::PlatformAdmin, 'school_id' => null]);
        $invoice = $this->invoice(3);
        $path = "/plateforme/ecoles/{$this->school->slug}/factures/{$invoice->id}/reglement";
        $this->post($path)->assertForbidden();

        $this->enter($administrator);
        $data = ['method' => 'transfer', 'reference' => 'VIR-1', 'paid_on' => today()->toDateString()];
        $this->post($path, ['method' => 'online'] + $data)->assertSessionHasErrors('method');
        $this->post($path, $data)->assertSessionHasNoErrors();
        $this->post($path, $data)->assertSessionHasErrors('reference');
        $this->assertSame([Status::Paid, $administrator->id, 1], [($payment = $this->lastPayment())->status, $payment->recorded_by, $payment->settled_position]);
        $this->get("/plateforme/ecoles/{$this->school->slug}")->assertOk()->assertSee('VIR-1')->assertSee('1 tranche payée sur 3');
        $this->post(str_replace($this->school->slug, $this->createSchool('Autre')->slug, $path), ['reference' => 'VIR-2'] + $data)->assertNotFound();

        $this->post('/plateforme/ecoles', ['name' => 'École Neuve', 'short_name' => 'Neuve', 'director_name' => 'Direction', 'director_email' => 'neuve@example.test', 'is_pilot' => '1']);
        $new = School::where('slug', 'ecole-neuve')->sole();
        $this->assertTrue($new->isOnTrial() && $new->is_pilot && $new->subscription_expires_on->equalTo(today()->addDays(30)));
        $this->get('/plateforme/ecoles')->assertOk()->assertSee('Essai');
    }
}
