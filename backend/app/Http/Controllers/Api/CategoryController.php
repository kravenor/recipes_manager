<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('recipes')->orderBy('name')->get();

        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $category = Category::create($this->validateCategory($request));

        return response()->json($category->loadCount('recipes'), 201);
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        // Lo slug resta invariato: i link esistenti e i file esportati continuano a funzionare
        $category->update($this->validateCategory($request, $category));

        $this->reindexRecipes($category->recipes->modelKeys());

        return response()->json($category->loadCount('recipes')->unsetRelation('recipes'));
    }

    public function destroy($id)
    {
        // Le ricette restano: la foreign key elimina solo le associazioni
        $category = Category::findOrFail($id);
        $recipeIds = $category->recipes->modelKeys();
        $category->delete();
        $this->reindexRecipes($recipeIds);

        return response()->json(['message' => 'Category deleted successfully']);
    }

    /**
     * Il nome della categoria fa parte del testo cercabile delle sue ricette.
     */
    private function reindexRecipes(array $recipeIds): void
    {
        Recipe::with(['ingredients', 'categories', 'tags'])->findMany($recipeIds)->searchable();
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                // Almeno una lettera o cifra, altrimenti lo slug sarebbe vuoto
                "regex:/[\pL\pN]/u",
                Rule::unique('categories', 'name')->ignore($category),
            ],
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Inserisci il nome della categoria.',
            'name.max' => 'Il nome non può superare i 255 caratteri.',
            'name.regex' => 'Il nome deve contenere almeno una lettera o un numero.',
            'name.unique' => 'Esiste già una categoria con questo nome.',
            'description.max' => 'La descrizione non può superare i 1000 caratteri.',
        ]);
    }
}
