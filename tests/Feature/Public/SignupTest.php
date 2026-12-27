<?php

namespace Tests\Feature\Public;

use App\Enums\Role;
use App\Models\Application;
use App\Models\IssuedDocument;
use App\Models\Program;
use App\Models\School;
use App\Models\SchoolSignup;
use App\Models\User;
use App\Notifications\ConfirmSchoolSignup;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class SignupTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private const PASSWORD = ['password' => 'mot2passe-long', 'password_confirmation' => 'mot2passe-long'];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function request(array $changes = [])
    {
        return $this->post('/ouvrir-une-ecole', array_replace([
            'school_name' => 'École des Hibiscus', 'city' => 'Daloa', 'director_name' => 'Awa Koffi',
            'email' => 'Awa@example.test', 'phone' => '07 00 00 00 00',
        ], $changes));
    }

    private function link(): string
    {
        $url = null;
        Notification::assertSentOnDemand(ConfirmSchoolSignup::class, function (ConfirmSchoolSignup $message, array $channels, object $to) use (&$url) {
            $url = $message->url;

            return $to->routes['mail'] === 'awa@example.test';
        });

        return $url;
    }

    /** Another person, another browser. */
    private function switchTo(User $user): static
    {
        return $this->flushSession()->enter($user);
    }

    private function openSchool(): School
    {
        $this->request()->assertSessionHasNoErrors();
        $this->post($this->link(), self::PASSWORD)->assertRedirect('/espace');

        return School::where('slug', 'ecole-des-hibiscus')->sole();
    }

    public function test_the_school_is_created_only_after_the_link(): void
    {
        $this->get('/ouvrir-une-ecole')->assertOk()->assertSee('30 jours');
        $this->request()->assertRedirect('/ouvrir-une-ecole')->assertSessionMissing('signup-link');
        $this->assertSame([0, 0, 1], [School::count(), User::count(), SchoolSignup::count()]);
        $url = $this->link();
        $this->assertStringNotContainsString(SchoolSignup::sole()->token_hash, $url);

        $this->get($url)->assertOk()->assertSee('École des Hibiscus');
        $this->assertSame(0, School::count());
        $this->post($url, self::PASSWORD)->assertRedirect('/espace');

        $school = School::sole();
        $director = $school->users()->sole();
        $this->assertSame([true, false, today()->addDays(30)->toDateString()], [$school->isOnTrial(), $school->is_verified, $school->trial_ends_on->toDateString()]);
        $this->assertSame([Role::Director, 'awa@example.test', '+2250700000000'], [$director->role, $director->email, $director->phone]);
        $this->assertNotNull($director->email_verified_at);
        $this->assertAuthenticatedAs($director);
        $this->get('/espace')->assertRedirect('/two-factor/setup');
    }

    public function test_a_link_works_once_and_for_a_day(): void
    {
        $this->request();
        $url = $this->link();
        $this->post($url, ['password' => 'court', 'password_confirmation' => 'court'])->assertSessionHasErrors('password');
        $this->travel(25)->hours();
        $this->get($url)->assertNotFound()->assertSee('expiré');
        $this->post($url, self::PASSWORD)->assertRedirect($url);
        $this->assertSame(0, School::count());

        $this->travelBack();
        $this->post($url, self::PASSWORD)->assertRedirect('/espace');
        auth()->logout();
        $this->post($url, self::PASSWORD)->assertRedirect($url);
        $this->assertSame([1, 0], [School::count(), SchoolSignup::count()]);
    }

    public function test_expired_requests_are_erased_by_the_next_one(): void
    {
        $this->request();
        $this->travel(25)->hours();
        $this->request(['email' => 'autre@example.test']);
        $this->assertSame(['autre@example.test'], SchoolSignup::pluck('email')->all());
    }

    public function test_a_known_address_gets_the_same_answer(): void
    {
        $member = $this->createMember($this->createSchool(), Role::Teacher, ['email' => 'awa@example.test']);
        $this->request()->assertRedirect('/ouvrir-une-ecole')->assertSessionHas('signup-sent')->assertSessionHasNoErrors();
        $this->assertSame(0, SchoolSignup::count());
        Notification::assertSentOnDemand(ConfirmSchoolSignup::class, fn (ConfirmSchoolSignup $message) => $message->url === null);
        $this->assertSame(Role::Teacher, $member->fresh()->role);
    }

    public function test_an_address_taken_in_the_meantime_opens_nothing(): void
    {
        $this->request();
        $this->createMember($this->createSchool(), Role::Teacher, ['email' => 'awa@example.test']);
        $this->post($this->link(), self::PASSWORD)->assertRedirect();
        $this->assertGuest();
        $this->assertSame(1, School::count());
    }

    public function test_robots_bad_entries_and_repeated_requests_stop_there(): void
    {
        $this->request(['website' => 'x'])->assertSessionHas('signup-sent');
        $this->request(['phone' => '12', 'email' => 'non'])->assertSessionHasErrors(['phone', 'email']);
        $this->request(['email' => ['x']])->assertSessionHasErrors('email');
        $this->assertSame(0, SchoolSignup::count());
        Notification::assertNothingSent();

        foreach (range(1, 2) as $time) {
            $this->request()->assertRedirect();
        }
        $this->request(['email' => 'AWA@example.test'])->assertTooManyRequests();
    }

    public function test_it_is_closed_in_the_demo_and_when_no_message_can_leave(): void
    {
        config(['mail.default' => 'log']);
        $this->get('/ouvrir-une-ecole')->assertOk()->assertSee('pas disponible')->assertDontSee('school_name');
        $this->request()->assertForbidden();
        config(['mail.default' => 'array', 'app.demo' => true]);
        $this->get('/ouvrir-une-ecole')->assertOk()->assertDontSee('school_name');
        $this->request()->assertSessionHasErrors('demo');
        $this->assertSame(0, SchoolSignup::count());
    }

    public function test_the_public_page_waits_for_the_platform(): void
    {
        $school = $this->openSchool();
        auth()->logout();
        $program = $this->inSchool($school, fn () => Program::create(['name' => 'Gestion', 'code' => 'G', 'cycle' => 'bts', 'is_open' => true]));
        $application = ['program_id' => $program->id, 'last_name' => 'Koffi', 'first_names' => 'Awa', 'phone' => '07 00 00 00 00', 'consent' => '1'];
        $page = "/ecole/{$school->slug}";
        $this->get('/')->assertOk()->assertDontSee($school->name);
        $this->get($page)->assertNotFound();
        $this->post("$page/preinscription", $application)->assertNotFound();
        $this->assertSame(0, Application::withoutGlobalScope('school')->count());

        $verify = "/plateforme/ecoles/{$school->slug}/validation";
        $this->switchTo($school->users()->sole())->post($verify)->assertForbidden();
        $this->switchTo(User::factory()->create(['role' => Role::Support, 'school_id' => null]))->post($verify)->assertForbidden();
        $this->switchTo(User::factory()->create(['role' => Role::PlatformAdmin, 'school_id' => null]));
        $this->get('/plateforme/ecoles')->assertSee('À vérifier');
        $this->get("/plateforme/ecoles/{$school->slug}")->assertSee('awa@example.test')->assertSee('Inscription en ligne');
        $this->post($verify)->assertRedirect();
        $this->get("/plateforme/ecoles/{$school->slug}")->assertDontSee('awa@example.test');

        auth()->logout();
        $this->get($page)->assertOk();
        $this->post("$page/preinscription", $application)->assertSessionHas('application');
    }

    public function test_the_first_steps_follow_the_school_and_nobody_else(): void
    {
        $other = $this->createSchool();
        $this->createStudent($other);
        $school = $this->openSchool();
        $this->switchTo($school->users()->sole())->get('/espace')->assertOk()->assertSee('Étapes terminées : 0 sur 6')->assertSee('page publique');

        $other->update(['address' => 'Rue fictive', 'phone' => '+2250700000000']);
        $this->switchTo($this->createMember($other, Role::Director))->get('/espace')->assertSee('Étapes terminées : 5 sur 6')->assertDontSee('page publique');
        $this->switchTo($this->createMember($other, Role::Teacher))->get('/espace')->assertDontSee('Préparer votre école');
        $this->switchTo($other->users()->where('role', Role::Director)->sole())->get('/espace')->assertDontSee('Préparer votre école');
    }

    public function test_the_message_carries_the_link_and_no_text_from_the_form(): void
    {
        $this->request(['school_name' => 'Gagnez un prix']);
        $url = $this->link();
        $html = (string) (new ConfirmSchoolSignup($url))->toMail(new \stdClass)->render();
        $this->assertStringContainsString($url, $html);
        $this->assertStringNotContainsString('Gagnez', $html);
        $reset = (string) (new ResetPassword('jeton'))->toMail(User::factory()->create(['role' => Role::Support, 'school_id' => null]))->render();
        foreach ([$html, $reset] as $message) {
            $this->assertStringContainsString('ne fonctionne pas, copiez cette adresse', $message);
            $this->assertStringContainsString('Tous droits réservés', $message);
            $this->assertDoesNotMatchRegularExpression('/trouble clicking|Regards|Hello|You are|rights reserved|did not/', $message);
        }
    }

    public function test_the_papers_of_an_unverified_school_prove_nothing(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $document = $this->inSchool($school, fn () => IssuedDocument::create(['student_id' => $student->id, 'kind' => 'certificate', 'number' => 'C-1', 'code' => 'codeabcdefghijklmnop', 'snapshot' => []]));
        $page = '/verifier/codeabcdefghijklmnop';
        $this->get($page)->assertOk()->assertSee('Document authentique');

        $school->update(['is_verified' => false]);
        $this->get($page)->assertOk()->assertSee('École non vérifiée')->assertDontSee('authentique')->assertDontSee('toujours valable');
        $this->inSchool($school, fn () => $document->update(['revoked_at' => now()]));
        $this->get($page)->assertSee('Document annulé');
    }

    public function test_another_name_must_be_checked_again(): void
    {
        $school = $this->createSchool('École Test');
        $form = ['name' => 'École Test', 'short_name' => 'École Test', 'primary_color' => '#0B2B4F', 'accent_color' => '#FFB347'];
        $this->enter($this->createMember($school, Role::Director));

        $this->put('/espace/reglages', ['name' => 'ECOLE TEST', 'city' => 'Man'] + $form)->assertSessionHasNoErrors();
        $this->assertTrue($school->fresh()->is_verified);
        $this->get("/ecole/{$school->slug}")->assertOk();

        $this->put('/espace/reglages', ['short_name' => 'Grande École'] + $form)->assertSessionHas('success', fn (string $message) => str_contains($message, 'vérification'));
        $this->assertFalse($school->fresh()->is_verified);
        $this->get("/ecole/{$school->slug}")->assertNotFound();
        // Coming back to the first name does not approve the school again.
        $this->put('/espace/reglages', $form);
        $this->assertFalse($school->fresh()->is_verified);

        $this->switchTo(User::factory()->create(['role' => Role::PlatformAdmin, 'school_id' => null]));
        $this->get("/plateforme/ecoles/{$school->slug}")->assertSee('Grande École')->assertSee('Valider l’école');
    }
}
