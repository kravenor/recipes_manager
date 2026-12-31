<?php

namespace Tests\Unit;

use App\Support\IngredientName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IngredientNameTest extends TestCase
{
    #[DataProvider('coveredIngredients')]
    public function test_covers_plurals_and_more_specific_names(string $available, string $needed): void
    {
        $this->assertTrue((new IngredientName($available))->covers($needed));
    }

    public static function coveredIngredients(): array
    {
        return [
            ['pomodori', 'pomodoro'], ['pomodoro', 'Pomodori ciliegini'], ['caffe', 'caffè'], ['uova', 'uovo'],
            ['fungo', 'funghi'], ['pesca', 'pesche'], ['arancia', 'arance'], ['cipolla rossa', 'cipolle rosse'],
            ['farina', 'farina 00'], ['aglio', 'agli'],
        ];
    }

    #[DataProvider('differentIngredients')]
    public function test_does_not_cover_different_ingredients(string $available, string $needed): void
    {
        $this->assertFalse((new IngredientName($available))->covers($needed));
    }

    public static function differentIngredients(): array
    {
        return [
            ['pepe', 'peperoncino'], ['pan', 'pancetta'], ['latte', 'cioccolato al latte'], ['vino', 'aceto di vino'],
            ['pesca', 'pesce'], ['farina 00', 'farina'], ['mele', 'miele'],
        ];
    }
}
