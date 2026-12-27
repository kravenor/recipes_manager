<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Elenco delle ricette con filtri e ordinamento combinabili.
 */
class RecipeCatalog
{
    private const DEFAULT_PER_PAGE = 15;

    /**
     * @param  array<string, mixed>  $filters  filtri validati da RecipeIndexRequest
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->tap(fn (Builder $query) => $this->applySort($query, $filters['sort'] ?? 'newest'))
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();
    }

    /**
     * @param  Collection<int, int>  $rankedIds  id già ordinati per pertinenza
     * @param  array<string, mixed>  $filters
     */
    public function paginateRanked(Collection $rankedIds, array $filters): LengthAwarePaginator
    {
        $query = $this->filteredQuery($filters)->whereIn('recipes.id', $rankedIds);

        if (isset($filters['sort'])) {
            $this->applySort($query, $filters['sort']);
        } else {
            $this->sortByRank($query, $rankedIds);
        }

        return $query
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();
    }

    private function filteredQuery(array $filters): Builder
    {
        $query = Recipe::query()
            ->with(['ingredients', 'categories', 'tags'])
            ->when($filters['category'] ?? null, fn (Builder $recipes, string $slug) => $recipes
                ->whereHas('categories', fn (Builder $category) => $category->where('slug', $slug)))
            ->when($filters['category_ids'] ?? null, fn (Builder $recipes, array $ids) => $recipes
                ->whereHas('categories', fn (Builder $category) => $category->whereIn('categories.id', $ids)))
            ->when($filters['tag'] ?? null, fn (Builder $recipes, string $slug) => $recipes
                ->whereHas('tags', fn (Builder $tag) => $tag->where('slug', $slug)))
            ->when($filters['difficulty'] ?? null, fn (Builder $recipes, string $difficulty) => $recipes
                ->where('difficulty', $difficulty))
            ->when($filters['max_time'] ?? null, fn (Builder $recipes, int|string $minutes) => $recipes
                ->takingAtMost((int) $minutes));

        $ingredients = $filters['ingredients'] ?? [];

        if ($ingredients === []) {
            return $query;
        }

        return ($filters['match'] ?? 'all') === 'any'
            ? $query->withAnyIngredient($ingredients)
            : $query->withAllIngredients($ingredients);
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'title' => $query->orderBy('title'),
            'quickest' => $query->orderByTotalTime(),
            'random' => $query->inRandomOrder(),
            default => $query->orderByDesc('recipes.created_at'),
        };

        // Spareggio stabile: senza, una ricetta può comparire in due pagine e un'altra in nessuna
        $query->orderByDesc('recipes.id');
    }

    private function sortByRank(Builder $query, Collection $rankedIds): void
    {
        if ($rankedIds->isEmpty()) {
            return;
        }

        $branches = $rankedIds->map(fn () => 'WHEN ? THEN ?')->implode(' ');
        $bindings = $rankedIds->values()->flatMap(fn (int $id, int $position) => [$id, $position]);

        $query->orderByRaw("CASE recipes.id {$branches} END", $bindings->all());
    }
}
