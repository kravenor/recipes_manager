<?php

namespace App\Models;

use App\Support\IngredientName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'category'];

    public function recipes()
    {
        return $this->belongsToMany(Recipe::class, 'recipe_ingredient')
            ->withPivot('quantity', 'unit', 'notes');
    }

    public function scopeNameContains(Builder $query, string $text): void
    {
        // "%" e "_" digitati dall'utente sono testo, non caratteri jolly
        $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.self::escapeLike($text).'%']);
    }

    /**
     * Ingredienti che si possono sostituire con quello indicato: stesso criterio di IngredientName::covers().
     */
    public function scopeCoveredBy(Builder $query, string $name): void
    {
        $query->where(function (Builder $either) use ($name) {
            foreach ((new IngredientName($name))->variants as $variant) {
                $either->orWhere('name', $variant)
                    ->orWhereRaw("name LIKE ? ESCAPE '!'", [self::escapeLike($variant).' %']);
            }
        });
    }

    private static function escapeLike(string $text): string
    {
        return preg_replace('/[!%_]/', '!$0', $text);
    }
}
