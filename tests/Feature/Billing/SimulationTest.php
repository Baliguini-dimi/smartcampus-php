<?php

namespace Tests\Feature\Billing;

use App\Enums\Role;
use App\Enums\SubscriptionPaymentStatus as Status;
use App\Models\School;
use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class SimulationTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['billing.provider' => 'simulation']);
        $this->school = $this->createSchool();
        $this->school->update(['subscription_expires_on' => today()->addDays(10), 'trial_ends_on' => today()->addDays(10)]);
        $this->enter($this->createMember($this->school, Role::Director));
    }

    private function payment(): SubscriptionPayment
    {
        return SubscriptionPayment::withoutGlobalScope('school')->latest('id')->first();
    }

    /** @return string address of the simulated page */
    private function start(): string
    {
        $this->post('/espace/abonnement/factures', ['instalments' => 3]);
        $invoice = DB::table('subscription_invoices')->max('id');
        $this->post("/espace/abonnement/factures/$invoice/payer", ['method' => 'wave'])->assertSessionHasNoErrors();
        $page = '/espace/abonnement/simulation/'.$this->payment()->reference;
        $this->get($page)->assertOk()->assertSee('Aucun argent réel');

        return $page;
    }

    public function test_a_simulated_payment_opens_the_months(): void
    {
        $this->get('/espace/abonnement')->assertSee('Aucun argent réel');
        $page = $this->start();
        $this->post($page, ['outcome' => 'other'])->assertSessionHasErrors('outcome');
        $this->followingRedirects()->post($page, ['outcome' => 'paid'])->assertOk()->assertSee('Paiement confirmé');

        $this->assertSame([Status::Paid, 'wave'], [$this->payment()->status, $this->payment()->channel]);
        $this->assertTrue($this->school->fresh()->subscription_expires_on->equalTo(today()->addDays(11)->addMonthsNoOverflow(4)->subDay()));
        $this->get($page)->assertRedirect('/espace/abonnement');
    }

    public function test_a_refusal_or_a_wrong_amount_opens_nothing(): void
    {
        foreach (['refused' => Status::Pending, 'wrong_amount' => Status::ToReview] as $outcome => $status) {
            $page = $this->start();
            $this->followingRedirects()->post($page, ['outcome' => $outcome])->assertOk();
            $this->assertSame($status, $this->payment()->status);
        }

        $this->assertTrue($this->school->fresh()->isOnTrial());
    }

    public function test_another_school_or_another_role_cannot_play(): void
    {
        $page = $this->start();
        $this->enter($this->createMember($this->school, Role::Accountant))->post($page, ['outcome' => 'paid'])->assertForbidden();
        $this->enter($this->createMember($this->createSchool('Autre'), Role::Director));
        $this->get($page)->assertNotFound();
        $this->post($page, ['outcome' => 'paid'])->assertNotFound();
        $this->assertSame(Status::Pending, $this->payment()->status);
    }

    public function test_a_real_site_never_simulates(): void
    {
        $page = $this->start();
        config(['billing.provider' => 'jeko']);
        $this->post($page, ['outcome' => 'paid'])->assertNotFound();

        config(['billing.provider' => 'simulation']);
        $this->post($page, ['outcome' => 'paid']);
        $this->app['env'] = 'production';
        $this->get($page)->assertNotFound();
        $this->get('/espace/abonnement')->assertOk()->assertSee('pas encore ouvert');
        $this->get('/espace/abonnement/retour?reference='.$this->payment()->reference);
        $this->app['env'] = 'testing';
        $this->assertSame(Status::Pending, $this->payment()->status);
    }

    public function test_the_demo_simulates_even_with_the_keys_of_a_provider(): void
    {
        config(['app.demo' => true, 'billing.provider' => 'jeko', 'services.jeko' => ['key' => 'key', 'key_id' => 'id', 'store_id' => 'store', 'webhook_secret' => 'secret']]);
        $page = $this->start();
        $this->followingRedirects()->post($page, ['outcome' => 'paid'])->assertSee('Paiement confirmé');
        $this->assertSame(Status::Paid, $this->payment()->status);
        Http::assertNothingSent();

        // The public demo runs as a production site.
        $this->app['env'] = 'production';
        $this->get('/espace/abonnement')->assertOk()->assertDontSee('pas encore ouvert');
        $this->app['env'] = 'testing';
    }
}
