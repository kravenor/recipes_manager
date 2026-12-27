<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecipeRequest extends FormRequest
{
    public function rules(): array
    {
        // In modifica si possono inviare solo i campi cambiati
        $presence = $this->isMethod('POST') ? 'required' : 'sometimes|required';

        return [
            'title' => "{$presence}|string|max:255",
            'description' => 'nullable|string',
            'instructions' => "{$presence}|string",
            'prep_time' => 'nullable|integer|min:0',
            'cook_time' => 'nullable|integer|min:0',
            'servings' => 'nullable|integer|min:1',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
            // Solo http(s): l'indirizzo finisce in un attributo src. Il limite è quello della colonna
            'image_url' => 'nullable|string|url:http,https|max:255',
            'ingredients' => 'nullable|array',
            'ingredients.*.id' => 'required|integer|exists:ingredients,id',
            'ingredients.*.quantity' => 'nullable|numeric|min:0|max:99999999',
            'ingredients.*.unit' => 'nullable|string|max:255',
            'ingredients.*.notes' => 'nullable|string',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'integer|exists:tags,id',
            'tags' => 'nullable|array|max:20',
            // Almeno una lettera o cifra, altrimenti lo slug sarebbe vuoto
            'tags.*' => ['string', 'max:50', 'regex:/[\pL\pN]/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Inserisci un titolo per la ricetta.',
            'title.max' => 'Il titolo non può superare i 255 caratteri.',
            'instructions.required' => 'Inserisci le istruzioni della ricetta.',
            'prep_time.*' => 'Il tempo di preparazione deve essere un numero intero di minuti.',
            'cook_time.*' => 'Il tempo di cottura deve essere un numero intero di minuti.',
            'servings.*' => 'Le porzioni devono essere almeno 1.',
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
