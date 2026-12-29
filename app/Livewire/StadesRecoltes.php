<?php

namespace App\Livewire;

use App\Traits\RequiresFoodEditor;
use App\Models\Alstade;
use Livewire\Component;

class StadesRecoltes extends Component
{
    use RequiresFoodEditor;

    public $editItem = [];
    public $nouvelItem = [];
    public $titre = "Stades de récolte";
    public $editMode = 0;
    public $libelles = [];

    public function mount()
    {
        $this->libelles = config('aliments.stades_libelles');
        $this->editItem['id'] = '';    
    }

    public function edit($editItem_id)
    {
        $this->editMode = $editItem_id;
        $this->editItem = Alstade::find($editItem_id)->toArray();
    }

    public function update()
    {
        $this->validate(['editItem.nom' => 'required|string|max:191']);
        $this->editMode = 0;
        Alstade::where('id', $this->editItem['id'])
            ->update([
                "nom" => $this->editItem['nom'],
            ]);
    }

    public function store()
    {
        $this->validate(['nouvelItem.nom' => 'required|string|max:191']);
        $Alstade = new Alstade();
        $Alstade->nom = $this->nouvelItem['nom'];
        $Alstade->save();
        $this->nouvelItem = [];
    }

    public function destroy(int $item_id)
    {
        $this->resetErrorBag('delete');
        if (! Alstade::whereKey($item_id)->doesntHave('aliments')->delete()) {
            $this->addError('delete', 'Suppression impossible. Vérifiez les aliments associés.');
        }
    }


    public function render()
    {
        return view('livewire.stades-recoltes', [
            'alstades' => Alstade::withCount('aliments')->get(),
        ]);
    }
}
