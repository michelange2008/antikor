<?php

namespace App\Livewire\Aromaliste;

use App\Models\Formation;
use App\Models\Phytoprep;
use Illuminate\Database\Eloquent\Collection;
use App\Traits\RequiresIntranet;
use Livewire\Component;

class FormationsPreparations extends Component
{
    use RequiresIntranet;

    public Collection $formations;
    public Collection $preparations;
    public ?Formation $formation = null;
    public $formationPreparations;
    public int $formationId = 2;

    public function mount()
    {
        $this->formations = Formation::all();
        $this->preparations = Phytoprep::all();
        $this->formation = $this->formations->find($this->formationId) ?? $this->formations->first();
        $this->formationId = $this->formation?->id ?? 0;
        $this->formationPreparations = $this->formation?->preparations ?? new Collection();
    }

    public function choisitFormation($formationId)
    {
        $this->formationId = $formationId;
        $this->formation = Formation::findOrFail($formationId);
        $this->formationPreparations = $this->formation->preparations;
    }

    public function enlevePreparation($preparationId)
    {
        $this->requireAdmin();
        $this->formation->preparations()->detach($preparationId);
        $this->formationPreparations = $this->formation->preparations;

    }

    public function ajoutePreparation($preparationId)
    {
        $this->requireAdmin();
        $this->formation->preparations()->attach($preparationId);
        $this->formationPreparations = $this->formation->preparations;

    }
    public function render()
    {
        return view('livewire.aromaliste.formations-preparations');
    }
}
