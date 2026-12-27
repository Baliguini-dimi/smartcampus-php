<?php

namespace Tests\Feature\Billing;

use App\Enums\Role;
use App\Enums\SubscriptionPaymentStatus as Status;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class JekoTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private const PAGE = 'https://pay.jeko.africa/pay_request/pr/';

    private School $school;

    private SubscriptionInvoice $invoice;

    /** What the fake Jèko changes in its answer. */
    private array $found = ['status' => 'pending'];

    private array $opened = [];

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.provider' => 'jeko', 'services.jeko' => ['key' => 'key', 'key_id' => 'key-id', 'store_id' => 'store', 'webhook_secret' => 'secret']]);
        Http::preventStrayRequests();
        Http::fake([
            'api.jeko.africa/partner_api/payment_requests' => function ($request) {
                $id = 'pr-'.(count($this->sent) + 1);
                $this->sent[$id] = $request->data();

                return Http::response([...['id' => $id, 'status' => 'pending', 'redirectUrl' => self::PAGE.$id], ...$this->opened], 201);
            },
            'api.jeko.africa/partner_api/payment_requests/*' => function ($request) {
                $sent = $this->sent[$id = basename($request->url())];

                return Http::response(array_replace_recursive([
                    'id' => $id, 'storeId' => 'store', 'reference' => $sent['reference'], 'paymentMethod' => 'wave',
                    'transaction' => ['id' => "txn-$id", 'amount' => ['amount' => $sent['amountCents'], 'currency' => 'XOF']],
                ], $this->found));
            },
        ]);

        $this->school = $this->createSchool();
        $this->school->update(['subscription_expires_on' => today()->addDays(10), 'trial_ends_on' => today()->addDays(10)]);
        $this->enter($this->createMember($this->school, Role::Director));
        $this->invoice = $this->issue();
    }

    private function issue(int $instalments = 1): SubscriptionInvoice
    {
        $this->post('/espace/abonnement/factures', ['instalments' => $instalments])->assertSessionHasNoErrors();

        return $this->inSchool($this->school, fn () => SubscriptionInvoice::latest('id')->first());
    }

    private function pay(string $method = 'wave'): TestResponse
    {
        return $this->post("/espace/abonnement/factures/{$this->invoice->id}/payer", ['method' => $method]);
    }

    private function payment(): SubscriptionPayment
    {
        return SubscriptionPayment::withoutGlobalScope('school')->latest('id')->first();
    }

    private function message(string $reference, ?string $signature = null, string $event = 'TRANSACTION_COMPLETED'): TestResponse
    {
        $body = json_encode(['status' => 'success', 'transactionDetails' => ['reference' => $reference]]);

        return $this->call('POST', '/paiements/messages', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_JEKO_EVENT' => $event, 'HTTP_JEKO_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'secret'),
        ], content: $body);
    }

    public function test_the_direction_pays_with_the_chosen_method(): void
    {
        $this->get('/espace/abonnement')->assertSee('Orange Money')->assertSee('Jèko')->assertDontSee('mode test');
        $this->pay('')->assertSessionHasErrors('method');
        $this->pay('bitcoin')->assertSessionHasErrors('method');
        $this->pay('orange')->assertRedirect(self::PAGE.'pr-1');

        $payment = $this->payment();
        $return = route('billing.return').'?reference='.$payment->reference;
        $this->assertSame('pr-1', $payment->provider_token);
        $this->assertSame([
            'storeId' => 'store', 'amountCents' => 35000000, 'currency' => 'XOF', 'reference' => $payment->reference,
            'paymentDetails' => ['type' => 'redirect', 'data' => ['paymentMethod' => 'orange', 'successUrl' => $return, 'errorUrl' => $return]],
        ], $this->sent['pr-1']);
        Http::assertSent(fn ($request) => $request->hasHeader('X-API-KEY', 'key') && $request->hasHeader('X-API-KEY-ID', 'key-id'));

        $this->get($return)->assertRedirect('/espace/abonnement');
        $this->assertSame(Status::Pending, $this->payment()->status);

        $this->found = ['status' => 'success'];
        $this->get($return)->assertSessionHas('success');
        $this->assertSame([Status::Paid, 'txn-pr-1', 'wave'], [($paid = $this->payment())->status, $paid->provider_reference, $paid->channel]);
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo(today()->addDays(10)->addYear()));
    }

    public function test_repeated_messages_count_once(): void
    {
        $this->pay();
        $this->found = ['status' => 'success'];
        $this->message($this->payment()->reference)->assertOk();
        $end = $this->school->fresh()->subscription_expires_on;
        $this->message($this->payment()->reference)->assertOk();
        $this->assertSame(Status::Paid, $this->payment()->status);
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo($end));
    }

    public function test_a_false_message_is_refused(): void
    {
        $this->pay();
        $this->found = ['status' => 'success'];
        $reference = $this->payment()->reference;
        $this->message($reference, 'false')->assertUnauthorized();
        $this->message($reference, '')->assertUnauthorized();
        $this->message($reference, event: 'TRANSFER_COMPLETED')->assertOk();
        $this->message('SC-unknown')->assertOk();

        config(['services.jeko.webhook_secret' => null]);
        $this->message($reference, hash_hmac('sha256', json_encode(['status' => 'success', 'transactionDetails' => ['reference' => $reference]]), ''))->assertUnauthorized();
        $this->assertSame(Status::Pending, $this->payment()->status);
    }

    public function test_money_that_does_not_match_opens_nothing(): void
    {
        $end = $this->school->fresh()->subscription_expires_on;

        foreach ([['amount' => 100], ['amount' => 35000050], ['currency' => 'NGN']] as $wrong) {
            $this->pay();
            $this->found = ['status' => 'success', 'transaction' => ['amount' => $wrong]];
            $this->message($this->payment()->reference)->assertOk();
            $this->assertSame(Status::ToReview, $this->payment()->status);
            $this->found = ['status' => 'pending'];
        }

        $this->pay();
        foreach ([['reference' => 'another'], ['storeId' => 'another']] as $wrong) {
            $this->found = ['status' => 'success', ...$wrong];
            $this->message($this->payment()->reference)->assertStatus(503);
            $this->assertSame(Status::Pending, $this->payment()->status);
        }

        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo($end));
    }

    public function test_a_page_outside_jeko_is_never_opened(): void
    {
        $this->opened = ['redirectUrl' => 'https://pay.jeko.africa.example.test/pr'];
        $this->from('/espace/abonnement')->pay()->assertRedirect('/espace/abonnement')->assertSessionHasErrors('payment');
        $this->assertNull($this->payment()->provider_token);

        // The attempt that never opened does not block the next one.
        $this->opened = [];
        $this->pay()->assertRedirect(self::PAGE.'pr-2');
    }

    public function test_an_amount_above_the_limit_is_paid_in_instalments(): void
    {
        $this->post("/espace/abonnement/factures/{$this->invoice->id}/annuler");
        config(['billing.minimum_students' => 1000]);
        $this->get('/espace/abonnement')->assertSee('dépasse la limite du paiement en ligne');
        $this->invoice = $this->issue();
        $this->get('/espace/abonnement')->assertSee('par opération')->assertDontSee('Moyen de paiement');
        $this->pay()->assertSessionHasErrors('payment');
        $this->assertSame([0, []], [SubscriptionPayment::withoutGlobalScope('school')->count(), $this->sent]);

        $this->post("/espace/abonnement/factures/{$this->invoice->id}/annuler");
        $this->invoice = $this->issue(3);
        $this->pay()->assertRedirect(self::PAGE.'pr-1');
    }

    public function test_nothing_opens_without_the_three_settings(): void
    {
        foreach (['key', 'key_id', 'store_id'] as $setting) {
            $value = config("services.jeko.$setting");
            config(["services.jeko.$setting" => null]);
            $this->get('/espace/abonnement')->assertSee('pas encore ouvert');
            $this->message('SC-any')->assertNotFound();
            config(["services.jeko.$setting" => $value]);
        }
    }
}
