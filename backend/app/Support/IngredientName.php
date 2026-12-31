<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Confronto tra nomi di ingredienti: "pomodori" copre "pomodoro ciliegino",
 * ma "pepe" non copre "peperoncino" e "vino" non copre "aceto di vino".
 */
class IngredientName
{
    // Oltre, le combinazioni crescono troppo; nomi così lunghi sono già precisi
    private const MAX_INFLECTED_WORDS = 3;

    private const MIN_INFLECTED_LENGTH = 3;

    // Singolari e plurali, dalla desinenza più lunga: "pesca/pesche" resta distinta da "pesce/pesci"
    private const ENDINGS = [
        'uovo' => ['uovo', 'uova'],
        'uova' => ['uova', 'uovo'],
        'che' => ['che', 'ca'],
        'ghe' => ['ghe', 'ga'],
        'chi' => ['chi', 'co'],
        'ghi' => ['ghi', 'go'],
        'cia' => ['cia', 'ce', 'cie'],
        'gia' => ['gia', 'ge', 'gie'],
        'ca' => ['ca', 'che'],
        'ga' => ['ga', 'ghe'],
        'co' => ['co', 'chi', 'ci'],
        'go' => ['go', 'ghi', 'gi'],
        'ce' => ['ce', 'ci', 'cia'],
        'ge' => ['ge', 'gi', 'gia'],
        'io' => ['io', 'i'],
        'a' => ['a', 'e'],
        'e' => ['e', 'a', 'i'],
        'o' => ['o', 'i'],
        'i' => ['i', 'o', 'e', 'io'],
    ];

    /** @var array<int, string> */
    public readonly array $variants;

    public function __construct(string $name)
    {
        $words = preg_split('/\s+/u', self::normalize($name), -1, PREG_SPLIT_NO_EMPTY);

        $this->variants = $words === [] || count($words) > self::MAX_INFLECTED_WORDS
            ? [implode(' ', $words)]
            : $this->combineInflections($words);
    }

    public function covers(string $ingredient): bool
    {
        $ingredient = self::normalize($ingredient);

        foreach ($this->variants as $variant) {
            if ($ingredient === $variant || str_starts_with($ingredient, "{$variant} ")) {
                return true;
            }
        }

        return false;
    }

    private function combineInflections(array $words): array
    {
        $inflections = array_map($this->inflect(...), $words);

        return collect(array_shift($inflections))
            ->crossJoin(...$inflections)
            ->map(fn (array $combination) => implode(' ', $combination))
            ->all();
    }

    private function inflect(string $word): array
    {
        if (mb_strlen($word) < self::MIN_INFLECTED_LENGTH) {
            return [$word];
        }

        foreach (self::ENDINGS as $ending => $alternatives) {
            if (str_ends_with($word, $ending)) {
                $stem = substr($word, 0, -strlen($ending));

                return array_map(fn (string $alternative) => $stem.$alternative, $alternatives);
            }
        }

        return [$word];
    }

    private static function normalize(string $name): string
    {
        return Str::squish(mb_strtolower(Str::ascii($name)));
    }
}
