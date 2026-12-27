<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private function recipe(string $title, array $attributes = [], array $ingredients = []): Recipe
    {
        $recipe = Recipe::create(['title' => $title, 'instructions' => 'Cuoci.', ...$attributes]);

        foreach ($ingredients as $name) {
            $recipe->ingredients()->attach(Ingredient::firstOrCreate(['name' => $name]));
        }

        return $recipe;
    }

    private function titles(string $url): array
    {
        return $this->getJson($url)->assertOk()->json('data.*.title');
    }

    public function test_newest_recipes_come_first_even_with_equal_timestamps(): void
    {
        $this->freezeTime();
        $this->recipe('Prima');
        $this->recipe('Seconda');

        $this->assertSame(['Seconda', 'Prima'], $this->titles('/api/recipes'));
    }

    public function test_sorts_by_title_and_by_total_time_with_unknown_times_last(): void
    {
        $this->recipe('Brasato', ['prep_time' => 20, 'cook_time' => 180]);
        $this->recipe('Arancini');
        $this->recipe('Caprese', ['prep_time' => 10]);

        $this->assertSame(['Arancini', 'Brasato', 'Caprese'], $this->titles('/api/recipes?sort=title'));
        $this->assertSame(['Caprese', 'Brasato', 'Arancini'], $this->titles('/api/recipes?sort=quickest'));
    }

    public function test_max_time_uses_total_time_and_excludes_recipes_without_times(): void
    {
        $this->recipe('Al limite', ['prep_time' => 10, 'cook_time' => 20]);
        $this->recipe('Troppo lunga', ['prep_time' => 10, 'cook_time' => 21]);
        $this->recipe('Senza tempi');

        $this->assertSame(['Al limite'], $this->titles('/api/recipes?max_time=30'));
    }

    public function test_per_page_is_honoured_and_bounded(): void
    {
        $this->recipe('Uno');
        $this->recipe('Due');

        $this->getJson('/api/recipes?per_page=1')->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/recipes?per_page=1000')->assertJsonValidationErrors('per_page');
    }

    public function test_match_any_orders_by_fewest_missing_ingredients(): void
    {
        $this->recipe('Ne mancano due', [], ['uova', 'farina', 'latte']);
        $this->recipe('Completa', [], ['uova', 'zucchero']);
        $this->recipe('Estranea', [], ['pesce']);

        $this->getJson('/api/recipes?match=any&ingredients[]=uova&ingredients[]=zucchero')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Completa')
            ->assertJsonPath('data.0.missing_ingredients_count', 0)
            ->assertJsonPath('data.1.missing_ingredients_count', 2);
    }

    public function test_match_any_combines_with_other_filters(): void
    {
        $this->recipe('Facile', ['difficulty' => 'easy'], ['uova']);
        $this->recipe('Difficile', ['difficulty' => 'hard'], ['farina']);

        $this->assertSame(
            ['Difficile'],
            $this->titles('/api/recipes?match=any&difficulty=hard&ingredients[]=uova&ingredients[]=farina'),
        );
    }

    public function test_wildcards_in_ingredient_names_are_literal(): void
    {
        $this->recipe('Sugo', [], ['pomodoro']);
        $this->recipe('Torta', [], ['cioccolato 70%']);

        $this->assertSame(['Torta'], $this->titles('/api/recipes?ingredients[]=%25'));
    }

    public function test_tags_are_created_reused_and_listed_only_when_used(): void
    {
        Tag::create(['name' => 'Orfano']);
        $recipe = ['title' => 'Frittata', 'instructions' => 'Sbatti.', 'tags' => ['Veloce', 'veloce', 'Cena estiva']];

        $this->postJson('/api/recipes', $recipe)->assertCreated()->assertJsonCount(2, 'data.tags');
        $this->postJson('/api/recipes', ['title' => 'Toast', 'instructions' => 'Tosta.', 'tags' => ['Veloce']]);

        $this->getJson('/api/tags')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('1.name', 'Veloce')
            ->assertJsonPath('1.recipes_count', 2);
        $this->assertSame(['Toast', 'Frittata'], $this->titles('/api/recipes?tag=veloce'));
    }

    public function test_tag_without_letters_or_digits_is_rejected(): void
    {
        $this->postJson('/api/recipes', ['title' => 'X', 'instructions' => 'x', 'tags' => ['!!!']])
            ->assertJsonValidationErrors('tags.0');
    }

    public function test_update_keeps_relations_that_are_not_sent(): void
    {
        $recipe = $this->recipe('Sugo', [], ['pomodoro']);
        $recipe->tags()->attach(Tag::create(['name' => 'Base']));

        $this->putJson("/api/recipes/{$recipe->id}", ['title' => 'Sugo rosso'])
            ->assertOk()
            ->assertJsonCount(1, 'data.ingredients')
            ->assertJsonCount(1, 'data.tags');
    }

    public function test_image_url_must_be_http(): void
    {
        $recipe = ['title' => 'X', 'instructions' => 'x', 'image_url' => 'javascript://alert(1)'];

        $this->postJson('/api/recipes', $recipe)->assertJsonValidationErrors('image_url');
    }
}
