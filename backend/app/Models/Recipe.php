<?php

namespace App\Models;

use App\Models\Concerns\ToleratesSearchOutage;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    use HasFactory, Sluggable, ToleratesSearchOutage;

    private const TOTAL_TIME_SQL = '(COALESCE(prep_time, 0) + COALESCE(cook_time, 0))';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'instructions',
        'prep_time',
        'cook_time',
        'servings',
        'difficulty',
        'user_id',
        'image_url',
    ];

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title',
            ],
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients()
    {
        // Nell'ordine in cui sono stati scritti
        return $this->belongsToMany(Ingredient::class, 'recipe_ingredient')
            ->withPivot('quantity', 'unit', 'notes')
            ->orderByPivot('id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'recipe_category');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'recipe_tag');
    }

    public function scopeTakingAtMost(Builder $query, int $minutes): void
    {
        // Una ricetta senza alcun tempo indicato non è una ricetta veloce
        $query->whereRaw('COALESCE(prep_time, cook_time) IS NOT NULL')
            ->whereRaw(self::TOTAL_TIME_SQL.' <= ?', [$minutes]);
    }

    public function scopeOrderByTotalTime(Builder $query): void
    {
        $query->orderByRaw('COALESCE(prep_time, cook_time) IS NULL')
            ->orderByRaw(self::TOTAL_TIME_SQL);
    }

    /**
     * @param  array<int, string>  $names
     */
    public function scopeWithAllIngredients(Builder $query, array $names): void
    {
        foreach ($names as $name) {
            $query->whereHas('ingredients', fn (Builder $ingredient) => $ingredient->coveredBy($name));
        }
    }

    /**
     * Ricette con almeno uno degli ingredienti, prima quelle a cui ne mancano di meno.
     *
     * @param  array<int, string>  $names
     */
    public function scopeWithAnyIngredient(Builder $query, array $names): void
    {
        $matchesAnyName = fn (Builder $ingredient) => $ingredient->where(function (Builder $either) use ($names) {
            foreach ($names as $name) {
                $either->orWhere(fn (Builder $candidate) => $candidate->coveredBy($name));
            }
        });

        $query->whereHas('ingredients', $matchesAnyName)
            ->withCount([
                'ingredients',
                'ingredients as matched_ingredients_count' => $matchesAnyName,
            ])
            ->orderByRaw('ingredients_count - matched_ingredients_count')
            ->orderByDesc('matched_ingredients_count');
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'instructions' => $this->instructions,
            'ingredients' => $this->ingredients->pluck('name')->join(' '),
            'tags' => $this->tags->pluck('name')->join(' '),
            'categories' => $this->categories->pluck('name')->join(' '),
            'slug' => $this->slug,
            'difficulty' => $this->difficulty,
        ];
    }
}
