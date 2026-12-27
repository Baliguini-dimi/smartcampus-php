<?php

namespace Tests\Feature\Public;

use App\Services\Billing\SubscriptionPrice;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_the_front_page_presents_smartcampus_even_without_a_school(): void
    {
        $this->get('/')->assertOk()->assertSee('Gérez votre école')->assertSee('/ouvrir-une-ecole')->assertSee('30 jours');
    }

    public function test_the_prices_are_those_of_the_invoices(): void
    {
        config(['billing.student_price' => 3000, 'billing.setup_fee' => 90000]);
        $school = $this->createSchool();
        $invoice = $this->inSchool($school, fn () => app(SubscriptionPrice::class)->for($school));
        $page = $this->get('/')->assertSee(Money::format(3000))->assertSee(Money::format($invoice['subscription_amount']))
            ->assertSee(Money::format($invoice['setup_amount']))->assertSee(Money::format(990000))->assertDontSee('pilote')->getContent();
        preg_match('/id="page-data">(.+?)<\/script>/', $page, $data);
        $this->assertSame(['student' => 3000, 'minimum' => 100, 'setup' => 90000], json_decode($data[1], true));
    }

    public function test_a_real_school_is_never_shown_as_an_example(): void
    {
        $school = $this->createSchool('École Réelle');
        $this->get('/')->assertOk()->assertDontSee('École Réelle')->assertDontSee("/ecole/{$school->slug}");
    }

    public function test_the_demo_invites_to_a_visit(): void
    {
        config(['app.demo' => true]);
        $school = $this->createSchool();
        $this->get('/')->assertOk()->assertSee('Visiter la démonstration')->assertSee("/ecole/{$school->slug}")->assertDontSee('/ouvrir-une-ecole');
    }
}
