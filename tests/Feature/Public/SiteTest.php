<?php

namespace Tests\Feature\Public;

use App\Enums\Role;
use App\Models\Application;
use App\Models\IssuedDocument;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private function form(array $changes = []): array
    {
        return array_replace(['last_name' => 'N’Dri', 'first_names' => 'Aya Grâce', 'phone' => '07 00 00 00 00', 'consent' => '1'], $changes);
    }

    public function test_the_front_page_is_the_first_school_or_the_sign_in_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->createSchool('Une');
        $this->get('/')->assertOk()->assertSee('Une')->assertSee('Informatique');
        $this->get('/ecole/inconnue')->assertNotFound();
    }

    public function test_the_numbers_and_the_text_are_readable_without_motion(): void
    {
        $school = $this->createSchool();
        $this->createStudent($school);
        $page = $this->get('/')->assertOk()->assertSee('data-slides', false)->getContent();
        $this->assertMatchesRegularExpression('/data-count="1">\s*1\s*</', $page);
        $this->assertStringNotContainsString('opacity: 0', $page);
    }

    public function test_a_person_applies_to_the_right_school(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $mine = $this->inSchool($two, fn () => Program::first());
        $other = $this->inSchool($one, fn () => Program::first());

        $this->post('/ecole/deux/preinscription', $this->form(['program_id' => $other->id]))->assertSessionHasErrors('program_id');
        $this->post('/ecole/deux/preinscription', $this->form(['program_id' => $mine->id, 'status' => 'accepted', 'school_id' => $one->id]))->assertSessionHasNoErrors();
        $application = $this->inSchool($two, fn () => Application::sole());
        $this->assertSame('received', $application->status->value);
        $this->assertSame(0, $this->inSchool($one, fn () => Application::count()));
    }

    public function test_an_application_needs_consent_and_robots_are_ignored(): void
    {
        $school = $this->createSchool();
        $program = $this->inSchool($school, fn () => Program::first());
        $url = "/ecole/{$school->slug}/preinscription";
        $this->post($url, $this->form(['program_id' => $program->id, 'consent' => null]))->assertSessionHasErrors('consent');
        $this->post($url, $this->form(['program_id' => $program->id, 'website' => 'spam']))->assertRedirect();
        $this->assertSame(0, $this->inSchool($school, fn () => Application::count()));
    }

    public function test_a_document_is_checked_without_showing_its_content(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school, 'Koffi');
        $document = $this->inSchool($school, fn () => IssuedDocument::create([
            'student_id' => $student->id, 'kind' => 'transcript', 'number' => 'RN-1', 'code' => str_repeat('a', 32), 'snapshot' => ['average' => 1234],
        ]));
        $this->get('/verifier/'.$document->code)->assertOk()->assertSee('Document authentique')->assertSee('KOFFI A. M.')->assertDontSee('12,34')->assertDontSee('Awa');
        $this->inSchool($school, fn () => $document->update(['revoked_at' => now()]));
        $this->get('/verifier/'.$document->code)->assertSee('Document annulé');
        $this->get('/verifier/faux')->assertNotFound()->assertSee('Document inconnu');
    }

    public function test_an_expired_school_is_read_only(): void
    {
        $school = $this->createSchool();
        $school->update(['subscription_expires_on' => today()->subDays(config('billing.grace_days') + 1)]);
        $program = $this->inSchool($school, fn () => Program::first());
        $this->post("/ecole/{$school->slug}/preinscription", $this->form(['program_id' => $program->id]))->assertForbidden();
        $this->enter($this->createMember($school, Role::Registrar))->get('/espace')->assertOk();
    }

    public function test_a_missing_photo_leaves_its_place_to_the_drawing(): void
    {
        $this->blade('<x-photo name="does-not-exist" alt="Photo">Dessin</x-photo>')->assertSee('Dessin')->assertDontSee('<img', false);
    }
}
