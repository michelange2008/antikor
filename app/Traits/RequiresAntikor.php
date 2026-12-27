<?php

namespace App\Traits;

trait RequiresAntikor
{
    // Vérifier aussi les composants imbriqués à chaque requête Livewire.
    public function bootRequiresAntikor(): void
    {
        abort_unless(auth()->user()?->hasRole('antikor'), 403);
    }
}
