<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_my_notes_newest_first()
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->create(['content' => 'old', 'created_at' => now()->subDay()]);
        Note::factory()->for($user)->create(['content' => 'new']);
        Note::factory()->create(['content' => 'not mine']);

        $this->actingAs($user)->get(route('notes.index'))
            ->assertInertia(fn ($page) => $page
                ->component('notes/index')
                ->has('notes', 2)
                ->where('notes.0.content', 'new')
                ->where('notes.1.content', 'old')
            );
    }

    public function test_create_edit_and_delete()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('notes.store'), ['content' => 'That robot anime João liked'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $note = $user->notes()->sole();

        $this->patch(route('notes.update', $note), ['content' => 'Gurren Lagann?'])->assertSessionHasNoErrors();
        $this->assertSame('Gurren Lagann?', $note->refresh()->content);

        $this->delete(route('notes.destroy', $note))->assertRedirect();
        $this->assertNull($note->fresh());
    }

    public function test_content_is_required_and_limited()
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('notes.store'), ['content' => '  '])->assertSessionHasErrors('content');
        $this->post(route('notes.store'), ['content' => str_repeat('x', 501)])->assertSessionHasErrors('content');
    }

    public function test_cannot_change_someone_elses_note()
    {
        $note = Note::factory()->create(['content' => 'theirs']);
        $this->actingAs(User::factory()->create());

        $this->patch(route('notes.update', $note), ['content' => 'hacked'])->assertForbidden();
        $this->delete(route('notes.destroy', $note))->assertForbidden();
        $this->assertSame('theirs', $note->fresh()->content);
    }
}
