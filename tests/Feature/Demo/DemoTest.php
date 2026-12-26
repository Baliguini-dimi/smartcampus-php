<?php

namespace Tests\Feature\Demo;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_a_button_opens_an_account_only_in_the_demo(): void
    {
        $school = $this->createSchool();
        $teacher = $this->createMember($school, Role::Teacher, ['email' => 'teacher@example.test']);

        $this->post(route('demo.login', 'teacher'))->assertNotFound();
        $this->assertGuest();

        config(['app.demo' => true]);
        $this->post(route('demo.login', 'teacher'))->assertRedirect();
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_the_platform_never_opens_without_a_password(): void
    {
        config(['app.demo' => true]);
        $this->createMember($this->createSchool(), Role::Teacher, ['email' => 'platform_admin@example.test']);

        $this->post(route('demo.login', 'platform_admin'));
        $this->assertGuest();
    }

    public function test_the_demo_refuses_what_would_break_it_for_others(): void
    {
        $school = $this->createSchool();
        $director = $this->createMember($school, Role::Director);
        config(['app.demo' => true]);

        $this->enter($director)->from(route('dashboard'))->put(route('school.update'), ['name' => 'Autre nom'])->assertSessionHasErrors('demo');
        $this->assertSame('École Test', $school->fresh()->name);
    }

    public function test_errors_are_written_in_french(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar))->post(route('threads.store'), [])
            ->assertSessionHasErrors(['subject' => 'Le champ « objet » est à remplir.']);
    }
}
