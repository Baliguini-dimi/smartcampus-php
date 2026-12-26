<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_a_teacher_signs_in_and_out(): void
    {
        $teacher = $this->createMember($this->createSchool(), Role::Teacher);
        $this->post('/login', ['email' => $teacher->email, 'password' => 'test-password-1'])->assertRedirect('/espace');
        $this->get('/espace')->assertOk()->assertSee($teacher->name);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_attempts_are_limited_even_with_new_cookies(): void
    {
        $teacher = $this->createMember($this->createSchool(), Role::Teacher);

        foreach (range(1, 5) as $try) {
            $this->flushSession()->post('/login', ['email' => $teacher->email, 'password' => 'wrong']);
        }

        $this->flushSession()->post('/login', ['email' => $teacher->email, 'password' => 'test-password-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function protectedRoles(): array
    {
        return [[Role::Director], [Role::PlatformAdmin], [Role::Support]];
    }

    #[DataProvider('protectedRoles')]
    public function test_sensitive_roles_must_set_a_second_factor(Role $role): void
    {
        $user = User::factory()->create(['role' => $role, 'school_id' => $role->isPlatform() ? null : $this->createSchool()->id]);
        $this->actingAs($user)->get('/espace')->assertRedirect('/two-factor/setup');
        $this->get('/two-factor/setup')->assertOk();
        $code = (new Google2FA)->getCurrentOtp($user->fresh()->two_factor_secret);
        $this->post('/two-factor/setup', ['code' => $code])->assertOk()->assertSee('codes de secours');
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_a_blocked_account_is_closed_at_once(): void
    {
        $teacher = $this->createMember($this->createSchool(), Role::Teacher);
        $this->enter($teacher)->get('/espace')->assertOk();
        $teacher->forceFill(['is_active' => false])->save();
        $this->get('/espace')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_person_cannot_give_themselves_a_role(): void
    {
        $school = $this->createSchool();
        $student = $this->createMember($school, Role::Student);
        $this->enter($student)->put('/profil', ['name' => 'Autre Nom', 'role' => 'director', 'school_id' => 99])->assertSessionHasNoErrors();
        $this->assertSame([Role::Student, $school->id, 'Autre Nom'], [$student->fresh()->role, $student->fresh()->school_id, $student->fresh()->name]);
    }

    public function test_demo_accounts_exist_only_in_the_demo(): void
    {
        $this->createMember($this->createSchool(), Role::Teacher, ['email' => 'teacher@example.test']);
        $this->post('/demo/teacher')->assertNotFound();
        config(['app.demo' => true]);
        $this->post('/demo/platform_admin')->assertNotFound();
        $this->post('/demo/teacher')->assertRedirect('/espace');
        $this->put('/profil', ['name' => 'Visiteur'])->assertSessionHasErrors('demo');
    }
}
