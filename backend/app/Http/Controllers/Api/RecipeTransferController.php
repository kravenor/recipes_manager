<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecipeRequest;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Export e import di tutte le ricette in un file JSON portabile.
 *
 * Le relazioni sono serializzate per nome/slug, non per id, così il file
 * si può importare in un database diverso da quello di origine.
 */
class RecipeTransferController extends Controller
{
    private const FORMAT_VERSION = 1;

    private const MAX_RECIPES_PER_IMPORT = 1000;

    public function export(): JsonResponse
    {
        $recipes = Recipe::with(['ingredients', 'categories', 'tags'])
            ->orderBy('id')
            ->get()
            ->map(fn (Recipe $recipe) => [
                'title' => $recipe->title,
                'slug' => $recipe->slug,
                'description' => $recipe->description,
                'instructions' => $recipe->instructions,
                'prep_time' => $recipe->prep_time,
                'cook_time' => $recipe->cook_time,
                'servings' => $recipe->servings,
                'difficulty' => $recipe->difficulty,
                'image_url' => $recipe->image_url,
                'ingredients' => $recipe->ingredients->map(fn (Ingredient $ingredient) => [
                    'name' => $ingredient->name,
                    'category' => $ingredient->category,
                    'quantity' => $ingredient->pivot->quantity,
                    'unit' => $ingredient->pivot->unit,
                    'notes' => $ingredient->pivot->notes,
                ])->values(),
                'categories' => $recipe->categories->map(fn (Category $category) => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                ])->values(),
                'tags' => $recipe->tags->map(fn (Tag $tag) => [
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ])->values(),
            ]);

        $filename = 'ricette-'.now()->format('Y-m-d').'.json';

        return response()
            ->json([
                'version' => self::FORMAT_VERSION,
                'exported_at' => now()->toIso8601String(),
                'recipes' => $recipes,
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'version' => 'required|integer|in:'.self::FORMAT_VERSION,
            'recipes' => 'required|array|max:'.self::MAX_RECIPES_PER_IMPORT,
            'recipes.*.title' => 'required|string|max:255',
            'recipes.*.slug' => 'nullable|string|max:255',
            'recipes.*.description' => 'nullable|string|max:'.RecipeRequest::MAX_TEXT_LENGTH,
            'recipes.*.instructions' => 'required|string',
            'recipes.*.prep_time' => 'nullable|integer|min:0|max:'.RecipeRequest::MAX_MINUTES,
            'recipes.*.cook_time' => 'nullable|integer|min:0|max:'.RecipeRequest::MAX_MINUTES,
            'recipes.*.servings' => 'nullable|integer|min:1|max:'.RecipeRequest::MAX_SERVINGS,
            'recipes.*.difficulty' => 'nullable|string|in:easy,medium,hard',
            'recipes.*.image_url' => 'nullable|string|url',
            'recipes.*.ingredients' => 'nullable|array',
            'recipes.*.ingredients.*.name' => 'required|string|max:255',
            'recipes.*.ingredients.*.category' => 'nullable|string|max:255',
            'recipes.*.ingredients.*.quantity' => 'nullable|numeric',
            'recipes.*.ingredients.*.unit' => 'nullable|string|max:255',
            'recipes.*.ingredients.*.notes' => 'nullable|string',
            'recipes.*.categories' => 'nullable|array',
            'recipes.*.categories.*.name' => 'required|string|max:255',
            'recipes.*.categories.*.slug' => 'nullable|string|max:255',
            'recipes.*.categories.*.description' => 'nullable|string',
            'recipes.*.tags' => 'nullable|array',
            'recipes.*.tags.*.name' => 'required|string|max:255',
            'recipes.*.tags.*.slug' => 'nullable|string|max:255',
        ]);

        $created = [];
        $skipped = [];

        $importAll = function () use ($validated, &$created, &$skipped) {
            foreach ($validated['recipes'] as $data) {
                $slug = $data['slug'] ?? Str::slug($data['title']);

                if (Recipe::where('slug', $slug)->exists()) {
                    $skipped[] = $slug;

                    continue;
                }

                $recipe = $this->createRecipe($data, $slug);
                $created[] = $recipe->slug;
            }
        };
        Recipe::withoutSyncingToSearch(fn () => DB::transaction($importAll));

        // Un solo aggiornamento dell'indice, con le relazioni complete
        Recipe::with(['ingredients', 'categories', 'tags'])->whereIn('slug', $created)->get()->searchable();

        return response()->json([
            'data' => [
                'created' => $created,
                'skipped' => $skipped,
            ],
            'meta' => [
                'total' => count($validated['recipes']),
                'created_count' => count($created),
                'skipped_count' => count($skipped),
            ],
        ]);
    }

    private function createRecipe(array $data, string $slug): Recipe
    {
        $recipe = Recipe::create([
            ...collect($data)->only([
                'title',
                'description',
                'instructions',
                'prep_time',
                'cook_time',
                'servings',
                'difficulty',
                'image_url',
            ])->all(),
            'slug' => $slug,
        ]);

        $ingredients = collect($data['ingredients'] ?? [])->mapWithKeys(function (array $item) {
            $ingredient = Ingredient::firstOrCreate(
                ['name' => $item['name']],
                ['category' => $item['category'] ?? null],
            );

            return [$ingredient->id => [
                'quantity' => $item['quantity'] ?? null,
                'unit' => $item['unit'] ?? null,
                'notes' => $item['notes'] ?? null,
            ]];
        });
        $recipe->ingredients()->attach($ingredients);

        $categoryIds = collect($data['categories'] ?? [])->map(fn (array $item) => Category::firstOrCreate(
            ['slug' => $item['slug'] ?? Str::slug($item['name'])],
            ['name' => $item['name'], 'description' => $item['description'] ?? null],
        )->id)->unique();
        $recipe->categories()->attach($categoryIds);

        $tagIds = collect($data['tags'] ?? [])->map(fn (array $item) => Tag::firstOrCreate(
            ['slug' => $item['slug'] ?? Str::slug($item['name'])],
            ['name' => $item['name']],
        )->id)->unique();
        $recipe->tags()->attach($tagIds);

        return $recipe;
    }
}
