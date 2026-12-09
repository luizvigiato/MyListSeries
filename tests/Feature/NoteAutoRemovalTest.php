<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteAutoRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_is_prefilled_from_my_note_only()
    {
        $user = User::factory()->create();
        $mine = Note::factory()->for($user)->create(['content' => 'Frieren']);
        $theirs = Note::factory()->create(['content' => 'Secret']);
        $this->actingAs($user);

        $this->get(route('series.create', ['from_note' => $mine->id]))
            ->assertInertia(fn ($page) => $page->where('fromNote', ['id' => $mine->id, 'content' => 'Frieren']));

        $this->get(route('series.create', ['from_note' => $theirs->id]))
            ->assertInertia(fn ($page) => $page->where('fromNote', null));
    }

    public function test_saving_from_a_note_deletes_that_note()
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create(['content' => 'the robot one João liked']);

        $this->actingAs($user)->post(route('series.store'), ['name' => 'Gurren Lagann', 'from_note' => $note->id])
            ->assertSessionHasNoErrors();

        $this->assertNull($note->fresh());
    }

    public function test_from_note_of_another_user_is_ignored()
    {
        $note = Note::factory()->create(['content' => 'Frieren']);

        $this->actingAs(User::factory()->create())
            ->post(route('series.store'), ['name' => 'Dandadan', 'from_note' => $note->id])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($note->fresh());
    }

    public function test_notes_with_the_same_normalized_text_are_deleted()
    {
        $user = User::factory()->create();
        $exact = Note::factory()->for($user)->create(['content' => 'Attack on Titan ']);
        $accent = Note::factory()->for($user)->create(['content' => 'ATTACK  ON TITÁN']);
        $similar = Note::factory()->for($user)->create(['content' => 'algo tipo Attack on Titan']);
        $othersNote = Note::factory()->create(['content' => 'attack on titan']);

        $this->actingAs($user)->post(route('series.store'), ['name' => 'attack on titan'])
            ->assertSessionHasNoErrors();

        $this->assertNull($exact->fresh());
        $this->assertNull($accent->fresh());
        $this->assertNotNull($similar->fresh(), 'similar text is not the same series');
        $this->assertNotNull($othersNote->fresh(), "other users' notes are never touched");
    }

    public function test_toast_tells_how_many_notes_were_removed()
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->create(['content' => 'Naruto']);

        $this->actingAs($user)->post(route('series.store'), ['name' => 'Naruto'])
            ->assertInertiaFlash('toast.message', 'Series added · 1 note removed');
    }
}
