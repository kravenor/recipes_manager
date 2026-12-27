<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecipeIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:200',
            'category' => 'nullable|string|max:255',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer',
            'tag' => 'nullable|string|max:255',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
            'max_time' => 'nullable|integer|min:1',
            'ingredients' => 'nullable|array|max:50',
            'ingredients.*' => 'string|max:255',
            'match' => 'nullable|string|in:all,any',
            'sort' => 'nullable|string|in:newest,title,quickest,random',
            'per_page' => 'nullable|integer|min:1|max:60',
        ];
    }

    public function messages(): array
    {
        return array_fill_keys(
            ['*.string', '*.integer', '*.min', '*.max', '*.in', '*.array', '*.*.string', '*.*.integer', '*.*.max'],
            'Uno dei filtri non è valido: toglilo e riprova.',
        );
    }

    /**
     * Accetta anche un valore singolo (?ingredients=uova) e ignora quelli vuoti.
     */
    protected function prepareForValidation(): void
    {
        foreach (['ingredients', 'category_ids'] as $list) {
            if ($this->has($list)) {
                $this->merge([$list => array_values(array_filter((array) $this->input($list), 'filled'))]);
            }
        }
    }
}
