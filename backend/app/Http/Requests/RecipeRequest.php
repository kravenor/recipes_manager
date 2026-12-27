<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecipeRequest extends FormRequest
{
    // Una colonna TEXT contiene 65.535 byte, e un carattere può occuparne quattro
    public const MAX_TEXT_LENGTH = 16000;

    public const MAX_MINUTES = 100000;

    public const MAX_SERVINGS = 1000;

    public function rules(): array
    {
        // In modifica si possono inviare solo i campi cambiati
        $presence = $this->isMethod('POST') ? 'required' : 'sometimes|required';

        return [
            // Almeno una lettera o cifra, altrimenti lo slug sarebbe vuoto e la pagina irraggiungibile
            'title' => [...explode('|', $presence), 'string', 'max:255', 'regex:/[\pL\pN]/u'],
            'description' => 'nullable|string|max:'.self::MAX_TEXT_LENGTH,
            'instructions' => "{$presence}|string",
            'prep_time' => 'nullable|integer|min:0|max:'.self::MAX_MINUTES,
            'cook_time' => 'nullable|integer|min:0|max:'.self::MAX_MINUTES,
            'servings' => 'nullable|integer|min:1|max:'.self::MAX_SERVINGS,
            'difficulty' => 'nullable|string|in:easy,medium,hard',
            // Solo http(s): l'indirizzo finisce in un attributo src. Il limite è quello della colonna
            'image_url' => 'nullable|string|url:http,https|max:255',
            'ingredients' => 'nullable|array',
            'ingredients.*.id' => 'required|integer|exists:ingredients,id',
            'ingredients.*.quantity' => 'nullable|numeric|min:0|max:99999999',
            'ingredients.*.unit' => 'nullable|string|max:255',
            'ingredients.*.notes' => 'nullable|string|max:'.self::MAX_TEXT_LENGTH,
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'integer|exists:tags,id',
            'tags' => 'nullable|array|max:20',
            'tags.*' => ['string', 'max:50', 'regex:/[\pL\pN]/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Inserisci un titolo per la ricetta.',
            'title.max' => 'Il titolo non può superare i 255 caratteri.',
            'title.regex' => 'Il titolo deve contenere almeno una lettera o un numero.',
            'description.max' => 'La descrizione è troppo lunga.',
            'instructions.required' => 'Inserisci le istruzioni della ricetta.',
            'prep_time.*' => 'Il tempo di preparazione deve essere un numero intero di minuti.',
            'cook_time.*' => 'Il tempo di cottura deve essere un numero intero di minuti.',
            'servings.*' => 'Le porzioni devono essere un numero intero tra 1 e 1000.',
            'image_url.max' => "L'indirizzo dell'immagine non può superare i 255 caratteri.",
            'image_url.*' => "L'indirizzo dell'immagine deve iniziare con http:// o https://.",
            'ingredients.*.quantity.*' => 'Le quantità degli ingredienti devono essere numeri positivi.',
            'category_ids.*.exists' => 'Una delle categorie scelte non esiste più: ricarica la pagina.',
            'ingredients.*.id.exists' => 'Uno degli ingredienti scelti non esiste più: toglilo e aggiungilo di nuovo.',
            'tags.max' => 'Puoi aggiungere al massimo 20 tag.',
            'tags.*.*' => 'Ogni tag deve contenere lettere o numeri, fino a 50 caratteri.',
        ];
    }
}
