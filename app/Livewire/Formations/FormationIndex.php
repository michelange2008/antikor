<?php

namespace App\Livewire\Formations;

use App\Models\Formation;
use Livewire\Component;

class FormationIndex extends Component
{
    public $formations;

    function delete(Formation $formation)
    {
        abort_unless(auth()->user()?->hasRole('antikor'), 403);

        $formation->delete();
        $this->formations = Formation::all();
    }
    
    function mount()
    {
        $this->formations = Formation::all();    
    }
    public function render()
    {
        return view('livewire.formations.formation-index');
    }
}
