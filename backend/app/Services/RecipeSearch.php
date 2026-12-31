<?php

namespace App\Services;

use App\Models\Recipe;
use Elastic\Elasticsearch\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Ricerca testuale delle ricette, in ordine di pertinenza.
 *
 * Ogni parola significativa deve comparire nella ricetta, anche solo come inizio di parola.
 */
class RecipeSearch
{
    private const MAX_RESULTS = 500;

    private const ELASTIC_FIELDS = ['title^4', 'ingredients^2', 'tags^2', 'categories^2', 'description', 'instructions'];

    private const DATABASE_FIELDS = ['title', 'description', 'instructions'];

    private const DATABASE_RELATIONS = ['ingredients', 'tags', 'categories'];

    // Con parole più corte un refuso ammesso le trasformerebbe in un'altra ("sale", "sake")
    private const FUZZINESS = 'AUTO:4,8';

    private const MIN_PREFIX_LENGTH = 3;

    private const STOP_WORDS = [
        'a', 'ad', 'al', 'allo', 'alla', 'ai', 'agli', 'alle', 'all', 'con', 'col', 'da', 'dal', 'dalla', 'di', 'del',
        'dello', 'della', 'dei', 'degli', 'delle', 'dell', 'd', 'e', 'ed', 'il', 'lo', 'la', 'i', 'gli', 'le', 'l', 'in',
        'nel', 'nello', 'nella', 'nell', 'o', 'per', 'su', 'sul', 'sulla', 'senza', 'un', 'uno', 'una', 'the',
    ];

    /**
     * @return Collection<int, int> id delle ricette trovate, dalla più pertinente
     */
    public function findIds(string $text): Collection
    {
        $words = $this->significantWords($text);

        if ($words === []) {
            return collect();
        }

        try {
            return $this->findIdsInIndex($text, $words);
        } catch (Throwable $exception) {
            report($exception);

            return $this->findIdsInDatabase($text, $words);
        }
    }

    private function significantWords(string $text): array
    {
        $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($words, self::STOP_WORDS)) ?: $words;
    }

    private function findIdsInIndex(string $text, array $words): Collection
    {
        return Recipe::search($text, fn (Client $client) => $client->search([
            'index' => (new Recipe)->searchableAs(),
            'body' => [
                'size' => self::MAX_RESULTS,
                '_source' => false,
                'query' => ['bool' => [
                    'must' => array_map($this->wordQuery(...), $words),
                    'should' => [['match_phrase' => ['title' => ['query' => $text, 'boost' => 5]]]],
                ]],
            ],
        ])->asArray())->keys()->map(fn ($id) => (int) $id);
    }

    private function wordQuery(string $word): array
    {
        $match = ['query' => $word, 'fields' => self::ELASTIC_FIELDS];
        $alternatives = [
            ['multi_match' => [...$match, 'boost' => 3]],
            ['multi_match' => [...$match, 'fuzziness' => self::FUZZINESS, 'prefix_length' => 1]],
        ];

        if (mb_strlen($word) >= self::MIN_PREFIX_LENGTH) {
            $alternatives[] = ['multi_match' => [...$match, 'type' => 'phrase_prefix']];
        }

        return ['dis_max' => ['queries' => $alternatives]];
    }

    private function findIdsInDatabase(string $text, array $words): Collection
    {
        $query = Recipe::query();

        foreach ($words as $word) {
            $query->where(function (Builder $recipe) use ($word) {
                $recipe->whereAny(self::DATABASE_FIELDS, 'like', "%{$word}%");

                foreach (self::DATABASE_RELATIONS as $relation) {
                    $recipe->orWhereHas($relation, fn (Builder $related) => $related->where('name', 'like', "%{$word}%"));
                }
            });
        }

        return $query
            ->orderByRaw('title LIKE ? DESC', ["%{$text}%"])
            ->orderByRaw('title LIKE ? DESC', ["%{$words[0]}%"])
            ->orderBy('title')
            ->limit(self::MAX_RESULTS)
            ->pluck('id');
    }
}
