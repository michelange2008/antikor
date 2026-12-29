<?php

namespace App\Livewire;

use App\Traits\RequiresFoodEditor;
use App\Models\Altype;
use Livewire\Component;

class TypesAliments extends Component
{
    use RequiresFoodEditor;

    public $editItem = [];
    public $nouvelItem = [];
    public $couleurs = [];
    public $titre = "Types d'aliments";
    public $editMode = 0;
    public $libelles = [];

    public function mount()
    {
        $this->libelles = config('aliments.types_libelles');
        $this->editItem['id'] = '';    
    }

    public function edit($editItem_id)
    {
        $this->editMode = $editItem_id;
        $this->editItem = Altype::find($editItem_id)->toArray();
    }

    public function update()
    {
        $this->validate(['editItem.nom' => 'required|string|max:191']);
        $this->editMode = 0;
        Altype::where('id', $this->editItem['id'])
            ->update([
                "nom" => $this->editItem['nom'],
                "couleur" => $this->editItem['couleur'],
            ]);
    }

    public function store()
    {
        $this->validate(['nouvelItem.nom' => 'required|string|max:191']);
        $altype = new Altype();
        $altype->nom = $this->nouvelItem['nom'];
        $altype->couleur = $this->nouvelItem['couleur'] ?? '#111111';
        $altype->save();
        $this->nouvelItem = [];
    }

    public function destroy(int $altype_id)
    {
        $this->resetErrorBag('delete');
        if (! Altype::whereKey($altype_id)->doesntHave('aliments')->delete()) {
            $this->addError('delete', 'Suppression impossible. Vérifiez les aliments associés.');
        }
    }

    public function render()
    {
        return view('livewire.types-aliments', [
            'altypes' => Altype::withCount('aliments')->get(),
        ]);
    }
}
