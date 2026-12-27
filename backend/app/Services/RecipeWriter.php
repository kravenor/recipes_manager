<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Salva una ricetta con le sue relazioni in un'unica transazione e poi la indicizza.
 */
class RecipeWriter
{
    private const RELATION_KEYS = ['ingredients', 'category_ids', 'tag_ids', 'tags'];

    /**
     * @param  array<string, mixed>  $attributes  dati validati da RecipeRequest
     */
    public function create(array $attributes): Recipe
    {
        return $this->save(new Recipe, $attributes);
    }

    /**
     * Le relazioni assenti da $attributes restano invariate.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Recipe $recipe, array $attributes): Recipe
    {
        return $this->save($recipe, $attributes);
    }

    private function save(Recipe $recipe, array $attributes): Recipe
    {
        // Indicizza una volta sola, a transazione conclusa e con le relazioni complete
        Recipe::withoutSyncingToSearch(fn () => DB::transaction(function () use ($recipe, $attributes) {
            $recipe->fill(Arr::except($attributes, self::RELATION_KEYS))->save();
            $this->syncRelations($recipe, $attributes);
        }));

        $recipe->load(['ingredients', 'categories', 'tags'])->searchable();

        return $recipe;
    }

    private function syncRelations(Recipe $recipe, array $attributes): void
    {
        if (isset($attributes['ingredients'])) {
            // Riscritti da capo: l'ordine degli ingredienti è quello delle righe della tabella pivot
            $recipe->ingredients()->detach();
            $recipe->ingredients()->attach($this->ingredientPivots($attributes['ingredients']));
        }

        if (isset($attributes['category_ids'])) {
            $recipe->categories()->sync($attributes['category_ids']);
        }

        if (isset($attributes['tag_ids'])) {
            $recipe->tags()->sync($attributes['tag_ids']);
        }

        if (isset($attributes['tags'])) {
            $recipe->tags()->sync($this->findOrCreateTagIds($attributes['tags']));
        }
    }

    private function ingredientPivots(array $ingredients): array
    {
        return collect($ingredients)->mapWithKeys(fn (array $ingredient) => [
            $ingredient['id'] => [
                'quantity' => $ingredient['quantity'] ?? null,
                'unit' => $ingredient['unit'] ?? null,
                'notes' => $ingredient['notes'] ?? null,
            ],
        ])->all();
    }

    private function findOrCreateTagIds(array $names): array
    {
        return collect($names)
            ->map(fn (string $name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => trim($name)])->id)
            ->unique()
            ->all();
    }
}
