<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecipeIndexRequest;
use App\Http\Requests\RecipeRequest;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use App\Services\RecipeCatalog;
use App\Services\RecipeSearch;
use App\Services\RecipeWriter;

class RecipeController extends Controller
{
    public function index(RecipeIndexRequest $request, RecipeCatalog $catalog)
    {
        return RecipeResource::collection($catalog->paginate($request->validated()));
    }

    public function search(RecipeIndexRequest $request, RecipeCatalog $catalog, RecipeSearch $search)
    {
        $text = trim($request->validated('q') ?? '');

        if ($text === '') {
            return $this->index($request, $catalog);
        }

        return RecipeResource::collection(
            $catalog->paginateRanked($search->findIds($text), $request->validated())
        );
    }

    public function show($slug)
    {
        $recipe = Recipe::with(['ingredients', 'categories', 'tags', 'user'])
            ->where('slug', $slug)
            ->firstOrFail();

        return new RecipeResource($recipe);
    }

    public function store(RecipeRequest $request, RecipeWriter $writer)
    {
        return new RecipeResource($writer->create($request->validated()));
    }

    public function update(RecipeRequest $request, RecipeWriter $writer, $id)
    {
        return new RecipeResource($writer->update(Recipe::findOrFail($id), $request->validated()));
    }

    public function destroy($id)
    {
        Recipe::findOrFail($id)->delete();

        return response()->json(['message' => 'Recipe deleted successfully']);
    }
}
