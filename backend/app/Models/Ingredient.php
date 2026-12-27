<?php

namespace App\Models;

use App\Models\Concerns\ToleratesSearchOutage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory, ToleratesSearchOutage;

    protected $fillable = ['name', 'category'];

    public function recipes()
    {
        return $this->belongsToMany(Recipe::class, 'recipe_ingredient')
            ->withPivot('quantity', 'unit', 'notes');
    }

    public function scopeNameContains(Builder $query, string $text): void
    {
        // "%" e "_" digitati dall'utente sono testo, non caratteri jolly
        $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.preg_replace('/[!%_]/', '!$0', $text).'%']);
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
        ];
    }
}
