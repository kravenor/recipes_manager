<?php

namespace App\Models\Concerns;

use Laravel\Scout\Searchable;

/**
 * Indicizzazione Scout che non blocca le scritture sul database.
 *
 * Il database è la fonte di verità: se Elasticsearch non risponde l'errore viene
 * registrato e l'indice si riallinea con `scout:import`. Senza questa protezione
 * la richiesta fallisce dopo aver già salvato la ricetta, e chi riprova la duplica.
 */
trait ToleratesSearchOutage
{
    use Searchable {
        queueMakeSearchable as private makeSearchable;
        queueRemoveFromSearch as private removeFromSearch;
    }

    public function queueMakeSearchable($models): void
    {
        rescue(fn () => $this->makeSearchable($models));
    }

    public function queueRemoveFromSearch($models): void
    {
        rescue(fn () => $this->removeFromSearch($models));
    }
}
