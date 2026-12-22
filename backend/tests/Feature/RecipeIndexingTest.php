<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;
use Tests\TestCase;

class RecipeIndexingTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_contains_current_ingredients_after_store_and_update(): void
    {
        $engine = new class extends NullEngine
        {
            public array $documents = [];

            public function update($models)
            {
                foreach ($models as $model) {
                    $this->documents[$model->id] = $model->toSearchableArray();
                }
            }
        };
        app(EngineManager::class)->extend("recording", fn () => $engine);
        config(["scout.driver" => "recording"]);

        $egg = Ingredient::create(["name" => "uova"]);
        $rum = Ingredient::create(["name" => "rum"]);

        $id = $this->postJson("/api/recipes", [
            "title" => "Crema",
            "instructions" => "Mescola.",
            "ingredients" => [["id" => $egg->id]],
        ])->assertCreated()->json("data.id");
        $this->assertSame("uova", $engine->documents[$id]["ingredients"]);

        $this->putJson("/api/recipes/{$id}", ["ingredients" => [["id" => $rum->id]]])->assertOk();
        $this->assertSame("rum", $engine->documents[$id]["ingredients"]);
    }
}
