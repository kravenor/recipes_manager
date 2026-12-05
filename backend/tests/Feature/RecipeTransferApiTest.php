<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeTransferApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedRecipe(): Recipe
    {
        $recipe = Recipe::create([
            'title' => 'Pasta al pomodoro',
            'instructions' => 'Cuoci la pasta.',
            'servings' => 4,
            'difficulty' => 'easy',
        ]);
        $recipe->ingredients()->attach(
            Ingredient::create(['name' => 'pomodoro', 'category' => 'verdura']),
            ['quantity' => 400, 'unit' => 'g', 'notes' => 'pelati'],
        );
        $recipe->categories()->attach(Category::create(['name' => 'Primi']));
        $recipe->tags()->attach(Tag::create(['name' => 'Veloce']));

        return $recipe;
    }

    public function test_export_returns_all_recipes_as_downloadable_json(): void
    {
        $this->seedRecipe();

        $this->get('/api/recipes/export')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="ricette-'.now()->format('Y-m-d').'.json"')
            ->assertJsonPath('version', 1)
            ->assertJsonCount(1, 'recipes')
            ->assertJsonPath('recipes.0.slug', 'pasta-al-pomodoro')
            ->assertJsonPath('recipes.0.ingredients.0.name', 'pomodoro')
            ->assertJsonPath('recipes.0.ingredients.0.unit', 'g')
            ->assertJsonPath('recipes.0.categories.0.slug', 'primi')
            ->assertJsonPath('recipes.0.tags.0.slug', 'veloce');
    }

    public function test_exported_file_can_be_imported_into_an_empty_database(): void
    {
        $this->seedRecipe();
        $export = $this->getJson('/api/recipes/export')->json();

        Recipe::query()->delete();
        Ingredient::query()->delete();
        Category::query()->delete();
        Tag::query()->delete();

        $this->postJson('/api/recipes/import', $export)
            ->assertOk()
            ->assertJsonPath('meta.created_count', 1)
            ->assertJsonPath('meta.skipped_count', 0);

        $recipe = Recipe::with(['ingredients', 'categories', 'tags'])->sole();
        $this->assertSame('pasta-al-pomodoro', $recipe->slug);
        $this->assertSame(4, (int) $recipe->servings);
        $this->assertSame('pomodoro', $recipe->ingredients->first()->name);
        $this->assertSame('verdura', $recipe->ingredients->first()->category);
        $this->assertEquals(400, $recipe->ingredients->first()->pivot->quantity);
        $this->assertSame('pelati', $recipe->ingredients->first()->pivot->notes);
        $this->assertSame('primi', $recipe->categories->first()->slug);
        $this->assertSame('veloce', $recipe->tags->first()->slug);
    }

    public function test_import_skips_recipes_whose_slug_already_exists(): void
    {
        $existing = $this->seedRecipe();
        $export = $this->getJson('/api/recipes/export')->json();
        $export['recipes'][0]['title'] = 'Titolo cambiato';
        $export['recipes'][] = ['title' => 'Risotto', 'instructions' => 'Mescola.'];

        $this->postJson('/api/recipes/import', $export)
            ->assertOk()
            ->assertJsonPath('data.created', ['risotto'])
            ->assertJsonPath('data.skipped', ['pasta-al-pomodoro']);

        $this->assertSame('Pasta al pomodoro', $existing->fresh()->title);
        $this->assertSame(2, Recipe::count());
    }

    public function test_import_reuses_existing_ingredients_categories_and_tags(): void
    {
        $this->seedRecipe();
        $payload = ['version' => 1, 'recipes' => [[
            'title' => 'Bruschetta',
            'instructions' => 'Tosta il pane.',
            'ingredients' => [['name' => 'pomodoro']],
            'categories' => [['name' => 'Primi', 'slug' => 'primi']],
            'tags' => [['name' => 'Veloce']],
        ]]];

        $this->postJson('/api/recipes/import', $payload)->assertOk();

        $this->assertSame(1, Ingredient::count());
        $this->assertSame(1, Category::count());
        $this->assertSame(1, Tag::count());
    }

    public function test_import_rejects_invalid_file_without_creating_anything(): void
    {
        $this->postJson('/api/recipes/import', ['version' => 1, 'recipes' => [
            ['title' => 'Valida', 'instructions' => 'Ok.'],
            ['title' => 'Senza istruzioni'],
        ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['recipes.1.instructions']);

        $this->assertSame(0, Recipe::count());
    }

    public function test_import_rejects_unknown_format_version(): void
    {
        $this->postJson('/api/recipes/import', ['version' => 99, 'recipes' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['version']);
    }
}
