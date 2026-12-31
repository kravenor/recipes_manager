<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Scout\Builder;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;
use RuntimeException;
use Tests\TestCase;

class SearchOutageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $engine = new class extends NullEngine
        {
            public function update($models)
            {
                throw new RuntimeException('Search is down');
            }

            public function delete($models)
            {
                throw new RuntimeException('Search is down');
            }

            public function search(Builder $builder)
            {
                throw new RuntimeException('Search is down');
            }

            public function keys(Builder $builder)
            {
                throw new RuntimeException('Search is down');
            }
        };
        app(EngineManager::class)->extend('broken', fn () => $engine);
        config(['scout.driver' => 'broken']);
    }

    public function test_recipes_can_be_created_updated_and_deleted(): void
    {
        $id = $this->postJson('/api/recipes', ['title' => 'Sugo', 'instructions' => 'Cuoci.'])
            ->assertCreated()
            ->json('data.id');

        $this->putJson("/api/recipes/{$id}", ['title' => 'Sugo rosso'])->assertOk();
        $this->deleteJson("/api/recipes/{$id}")->assertOk();
        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_search_falls_back_to_the_database_with_title_matches_first(): void
    {
        $viaIngredient = Recipe::create(['title' => 'Amatriciana', 'instructions' => 'Cuoci.']);
        $viaIngredient->ingredients()->attach(Ingredient::create(['name' => 'pomodoro']));
        Recipe::create(['title' => 'Zuppa di pomodoro', 'instructions' => 'Cuoci.']);
        Recipe::create(['title' => 'Tiramisù', 'instructions' => 'Monta.']);

        $this->getJson('/api/recipes/search?q=pomodoro')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Zuppa di pomodoro')
            ->assertJsonPath('data.1.title', 'Amatriciana');
    }

    public function test_search_combines_with_filters(): void
    {
        Recipe::create(['title' => 'Pasta facile', 'instructions' => 'x', 'difficulty' => 'easy']);
        Recipe::create(['title' => 'Pasta difficile', 'instructions' => 'x', 'difficulty' => 'hard']);

        $this->getJson('/api/recipes/search?q=pasta&difficulty=hard')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pasta difficile');
    }
}
