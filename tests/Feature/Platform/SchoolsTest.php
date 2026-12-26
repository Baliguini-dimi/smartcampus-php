<?php

namespace Tests\Feature\Platform;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class SchoolsTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private function platform(Role $role): User
    {
        return User::factory()->create(['role' => $role, 'school_id' => null]);
    }

    public function test_the_administrator_opens_a_school_with_its_direction(): void
    {
        $this->enter($this->platform(Role::PlatformAdmin))->post('/plateforme/ecoles', [
            'name' => 'École Neuve', 'short_name' => 'Neuve', 'subscription_expires_on' => today()->addYear()->toDateString(),
            'director_name' => 'Direction Neuve', 'director_email' => 'direction@example.test',
        ])->assertSessionHas('password')->assertRedirect('/plateforme/ecoles/ecole-neuve');
        $director = User::where('email', 'direction@example.test')->sole();
        $this->assertSame([Role::Director, School::where('slug', 'ecole-neuve')->value('id')], [$director->role, $director->school_id]);
    }

    public function test_support_reads_with_a_trace_but_changes_nothing(): void
    {
        $school = $this->createSchool();
        $this->enter($this->platform(Role::Support));
        $this->get('/espace')->assertRedirect('/plateforme/ecoles');
        $this->get("/plateforme/ecoles/{$school->slug}")->assertOk();
        $this->assertSame(1, ActivityLog::where('action', 'platform.viewed')->count());
        $this->put("/plateforme/ecoles/{$school->slug}", ['subscription_expires_on' => '2030-01-01'])->assertForbidden();
        $this->post('/plateforme/ecoles', [])->assertForbidden();
    }

    public function test_a_direction_never_reaches_the_platform(): void
    {
        $this->enter($this->createMember($this->createSchool(), Role::Director))->get('/plateforme/ecoles')->assertForbidden();
    }

    public function test_a_closed_school_locks_its_accounts(): void
    {
        $school = $this->createSchool();
        $this->enter($this->platform(Role::PlatformAdmin))->put("/plateforme/ecoles/{$school->slug}", ['subscription_expires_on' => '2030-01-01'])->assertRedirect();
        $this->assertFalse($school->fresh()->is_active);
        $this->enter($this->createMember($school, Role::Teacher))->get('/espace')->assertForbidden();
        $this->get("/ecole/{$school->slug}")->assertNotFound();
    }
}
