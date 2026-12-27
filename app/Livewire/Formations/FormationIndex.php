<?php

namespace App\Livewire\Formations;

use App\Models\Formation;
use Livewire\Component;

class FormationIndex extends Component
{
    public function delete(Formation $formation): void
    {
        abort_unless(auth()->user()?->hasRole('antikor'), 403);

        $formation->delete();
    }

    public function render()
    {
        return view('livewire.formations.formation-index', [
            'formations' => Formation::with(['especes', 'duree'])->orderBy('id')->get(),
        ]);
    }
}
