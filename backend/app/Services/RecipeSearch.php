<?php

namespace App\Services;

use App\Models\Recipe;
use Elastic\Elasticsearch\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Ricerca testuale delle ricette, in ordine di pertinenza.
 */
class RecipeSearch
{
    private const MAX_RESULTS = 500;

    private const ELASTIC_FIELDS = ['title^4', 'ingredients^2', 'tags^2', 'description', 'instructions'];

    private const DATABASE_FIELDS = ['title', 'description', 'instructions'];

    /**
     * @return Collection<int, int> id delle ricette trovate, dalla più pertinente
     */
    public function findIds(string $text): Collection
    {
        try {
            return $this->findIdsInIndex($text);
        } catch (Throwable $exception) {
            report($exception);

            return $this->findIdsInDatabase($text);
        }
    }

    private function findIdsInIndex(string $text): Collection
    {
        // La query predefinita del driver usa la sintassi Lucene, dove "(" o "/" sono errori:
        // multi_match tratta il testo come semplici parole e tollera i refusi.
        return Recipe::search($text, fn (Client $client) => $client->search([
            'index' => (new Recipe)->searchableAs(),
            'body' => [
                'size' => self::MAX_RESULTS,
                '_source' => false,
                'query' => [
                    'multi_match' => [
                        'query' => $text,
                        'fields' => self::ELASTIC_FIELDS,
                        'fuzziness' => 'AUTO',
                        'prefix_length' => 1,
                    ],
                ],
            ],
        ])->asArray())->keys()->map(fn ($id) => (int) $id);
    }

    private function findIdsInDatabase(string $text): Collection
    {
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $query = Recipe::query();

        foreach ($words as $word) {
            $query->where(fn (Builder $recipe) => $recipe
                ->whereAny(self::DATABASE_FIELDS, 'like', "%{$word}%")
                ->orWhereHas('ingredients', fn (Builder $ingredient) => $ingredient->nameContains($word))
                ->orWhereHas('tags', fn (Builder $tag) => $tag->where('name', 'like', "%{$word}%")));
        }

        return $query
            ->orderByRaw('title LIKE ? DESC', ["%{$text}%"])
            ->orderBy('title')
            ->limit(self::MAX_RESULTS)
            ->pluck('id');
    }
}
