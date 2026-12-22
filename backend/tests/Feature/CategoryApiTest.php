<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    private function createRecipeIn(Category $category): Recipe
    {
        $recipe = Recipe::create(["title" => "Carbonara", "instructions" => "Cuoci."]);
        $recipe->categories()->attach($category);

        return $recipe;
    }

    public function test_index_includes_recipe_count(): void
    {
        $this->createRecipeIn(Category::create(["name" => "Primi"]));

        $this->getJson("/api/categories")
            ->assertOk()
            ->assertJsonPath("0.recipes_count", 1);
    }

    public function test_store_creates_category_with_slug(): void
    {
        $this->postJson("/api/categories", ["name" => " Piatti Unici ", "description" => "Completi"])
            ->assertCreated()
            ->assertJsonPath("name", "Piatti Unici")
            ->assertJsonPath("slug", "piatti-unici")
            ->assertJsonPath("recipes_count", 0);

        $this->assertDatabaseHas("categories", ["slug" => "piatti-unici", "description" => "Completi"]);
    }

    public function test_store_rejects_invalid_names(): void
    {
        Category::create(["name" => "Primi"]);

        foreach (["", "Primi", "🍕", str_repeat("a", 256)] as $name) {
            $this->postJson("/api/categories", ["name" => $name])
                ->assertJsonValidationErrors(["name"]);
        }

        $this->assertDatabaseCount("categories", 1);
    }

    public function test_update_changes_fields_and_keeps_slug(): void
    {
        $category = Category::create(["name" => "Primi", "description" => "Vecchia"]);

        $this->putJson("/api/categories/{$category->id}", ["name" => "Primi piatti", "description" => ""])
            ->assertOk()
            ->assertJsonPath("name", "Primi piatti")
            ->assertJsonPath("description", null)
            ->assertJsonPath("slug", "primi");
    }

    public function test_update_allows_own_name_but_rejects_another_category_name(): void
    {
        $category = Category::create(["name" => "Primi"]);
        Category::create(["name" => "Dolci"]);

        $this->putJson("/api/categories/{$category->id}", ["name" => "Primi"])->assertOk();
        $this->putJson("/api/categories/{$category->id}", ["name" => "Dolci"])
            ->assertJsonValidationErrors(["name"]);
    }

    public function test_destroy_removes_category_but_keeps_recipes(): void
    {
        $category = Category::create(["name" => "Primi"]);
        $recipe = $this->createRecipeIn($category);

        $this->deleteJson("/api/categories/{$category->id}")->assertOk();

        $this->assertModelMissing($category);
        $this->assertModelExists($recipe);
        $this->assertDatabaseCount("recipe_category", 0);
    }

    public function test_update_and_destroy_return_404_for_unknown_category(): void
    {
        $this->putJson("/api/categories/999", ["name" => "Primi"])->assertNotFound();
        $this->deleteJson("/api/categories/999")->assertNotFound();
    }
}
