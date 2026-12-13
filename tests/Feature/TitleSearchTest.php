<?php

namespace Tests\Feature;

use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitleSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_login()
    {
        $this->getJson(route('titles.search', ['q' => 'atta']))->assertUnauthorized();
    }

    public function test_finds_titles_registered_by_anyone_ignoring_case_and_accents()
    {
        Title::findOrCreateByName('Attack on Titan');
        Title::findOrCreateByName('Frieren');

        $this->actingAs(User::factory()->create())
            ->getJson(route('titles.search', ['q' => 'ATTÁ']))
            ->assertExactJson([['id' => Title::firstWhere('name', 'Attack on Titan')->id, 'name' => 'Attack on Titan']]);
    }

    public function test_less_than_two_letters_returns_nothing()
    {
        Title::findOrCreateByName('Attack on Titan');

        $this->actingAs(User::factory()->create())
            ->getJson(route('titles.search', ['q' => ' a ']))
            ->assertExactJson([]);
    }

    public function test_returns_at_most_8_with_prefix_matches_first()
    {
        foreach (range(1, 10) as $n) {
            Title::findOrCreateByName("The Show $n");
        }
        Title::findOrCreateByName('Show Me');

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('titles.search', ['q' => 'show']))
            ->assertJsonCount(8);

        $this->assertSame('Show Me', $response->json('0.name'));
    }

    public function test_like_wildcards_are_treated_as_text()
    {
        Title::findOrCreateByName('Frieren');
        Title::findOrCreateByName('100% Orange');
        Title::findOrCreateByName('Yes! Precure 5');
        $this->actingAs(User::factory()->create());

        $this->getJson(route('titles.search', ['q' => '%%']))->assertExactJson([]);
        // "!" is the escape character in the query: it must still match itself.
        $this->getJson(route('titles.search', ['q' => 's! p']))->assertExactJson([['id' => Title::where('name', 'Yes! Precure 5')->value('id'), 'name' => 'Yes! Precure 5']]);
        $this->getJson(route('titles.search', ['q' => '!%']))->assertExactJson([]);
        $this->getJson(route('titles.search', ['q' => '0% o']))->assertJsonPath('0.name', '100% Orange');
    }
}
