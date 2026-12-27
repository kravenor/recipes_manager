<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;

class TagController extends Controller
{
    public function index()
    {
        // Solo i tag in uso: quelli rimasti senza ricette non portano a nessun risultato
        $tags = Tag::has('recipes')->withCount('recipes')->orderBy('name')->get();

        return response()->json($tags);
    }
}
