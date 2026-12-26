<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\Program;
use App\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_each_person_sees_only_the_announcements_that_concern_him(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $account = $this->createMember($one, Role::Student);
        $this->createStudent($one, 'Kouassi', $account);
        $teacher = $this->createMember($one, Role::Teacher);
        $registrar = $this->createMember($one, Role::Registrar);
        $otherProgram = $this->inSchool($one, fn () => Program::create(['name' => 'Gestion', 'code' => 'GES', 'cycle' => 'bts']));
        $publish = fn (array $data) => $this->enter($registrar)->post('/espace/annonces', ['body' => 'Texte', 'audience' => 'everyone', ...$data])->assertSessionHasNoErrors();

        $publish(['title' => 'Pour tous']);
        $publish(['title' => 'Pour l’équipe', 'audience' => 'team']);
        $publish(['title' => 'Pour la gestion', 'program_id' => $otherProgram->id]);
        $this->inSchool($one, fn () => Announcement::create(['title' => 'Périmée', 'body' => 'x', 'audience' => 'everyone', 'published_at' => now(), 'expires_on' => today()->subDay()]));
        $foreign = $this->inSchool($two, fn () => Announcement::create(['title' => 'Autre école', 'body' => 'x', 'audience' => 'everyone', 'published_at' => now()]));

        $this->enter($account)->get('/espace/annonces')->assertSee('Pour tous')
            ->assertDontSee('Pour l’équipe')->assertDontSee('Pour la gestion')->assertDontSee('Périmée')->assertDontSee('Autre école');
        $this->enter($teacher)->get('/espace/annonces')->assertSee('Pour l’équipe')->assertDontSee('Pour la gestion');
        $this->enter($teacher)->post('/espace/annonces', ['title' => 'x', 'body' => 'x', 'audience' => 'everyone'])->assertForbidden();
        $this->enter($registrar)->delete("/espace/annonces/{$foreign->id}")->assertNotFound();
    }

    public function test_a_program_head_announces_to_his_programs_only(): void
    {
        $school = $this->createSchool();
        $head = $this->createMember($school, Role::ProgramHead);
        [$mine, $other] = $this->inSchool($school, function () use ($head) {
            $mine = Program::first();
            $mine->update(['head_id' => $head->id]);

            return [$mine, Program::create(['name' => 'Gestion', 'code' => 'GES', 'cycle' => 'bts'])];
        });
        $this->enter($head);
        $form = ['title' => 'Réunion', 'body' => 'Texte', 'audience' => 'students'];

        $this->post('/espace/annonces', $form)->assertSessionHasErrors('program_id');
        $this->post('/espace/annonces', [...$form, 'program_id' => $other->id])->assertSessionHasErrors('program_id');
        $this->post('/espace/annonces', [...$form, 'program_id' => $mine->id, 'is_public' => 1])->assertSessionHasErrors('is_public');
        $this->post('/espace/annonces', [...$form, 'program_id' => $mine->id])->assertSessionHasNoErrors();
    }

    public function test_messages_follow_who_may_write_to_whom(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $account = $this->createMember($one, Role::Student);
        $this->createStudent($one, 'Kouassi', $account);
        $teacher = $this->createMember($one, Role::Teacher);
        $stranger = $this->createMember($one, Role::Teacher);
        $registrar = $this->createMember($one, Role::Registrar);
        $guardian = $this->createMember($one, Role::Guardian);
        $foreign = $this->createMember($two, Role::Registrar);
        $this->inSchool($one, fn () => Course::first()->update(['teacher_id' => $teacher->id]));
        $message = fn ($to) => ['recipient_id' => $to->id, 'subject' => 'Question', 'body' => 'Bonjour'];

        $this->enter($guardian)->post('/espace/messages', $message($teacher))->assertNotFound();
        $this->enter($account)->post('/espace/messages', $message($stranger))->assertNotFound();
        $this->post('/espace/messages', $message($foreign))->assertNotFound();
        $this->post('/espace/messages', $message($registrar))->assertSessionHasNoErrors();
        $this->post('/espace/messages', $message($teacher))->assertSessionHasNoErrors();
        $thread = $this->inSchool($one, fn () => Thread::orderBy('id')->first());

        $this->enter($registrar)->get('/espace/messages')->assertSee('Non lu');
        $this->get("/espace/messages/{$thread->id}")->assertOk()->assertSee('Bonjour');
        $this->get('/espace/messages')->assertDontSee('Non lu');
        $this->post("/espace/messages/{$thread->id}", ['body' => 'Réponse'])->assertSessionHasNoErrors();
        $this->enter($account)->get('/espace/messages')->assertSee('Non lu');

        $this->enter($stranger)->get("/espace/messages/{$thread->id}")->assertNotFound();
        $this->post("/espace/messages/{$thread->id}", ['body' => 'x'])->assertNotFound();
        $this->enter($foreign)->get("/espace/messages/{$thread->id}")->assertNotFound();
        $this->get('/espace/messages')->assertDontSee('Question');
    }
}
