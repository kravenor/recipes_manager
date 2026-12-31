<?php

namespace App\Models\Concerns;

use Laravel\Scout\Searchable;

use function Illuminate\Support\defer;

/**
 * Indicizzazione Scout che non blocca le scritture sul database.
 *
 * Il database è la fonte di verità: l'indice si aggiorna dopo aver risposto, e se
 * Elasticsearch non funziona l'errore viene registrato. Senza questa protezione la
 * richiesta fallisce dopo aver già salvato la ricetta, e chi riprova la duplica.
 */
trait ToleratesSearchOutage
{
    use Searchable {
        queueMakeSearchable as private makeSearchable;
        queueRemoveFromSearch as private removeFromSearch;
    }

    public function queueMakeSearchable($models): void
    {
        defer(fn () => rescue(fn () => $this->makeSearchable($models)))->always();
    }

    public function queueRemoveFromSearch($models): void
    {
        defer(fn () => rescue(fn () => $this->removeFromSearch($models)))->always();
    }
}
