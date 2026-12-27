<?php

namespace App\Livewire\Aromaliste;

use App\Models\Phytoprep;
use App\Models\Phytoproduit;
use App\Models\Phytotype;
use Livewire\Attributes\On;
use App\Traits\RequiresAntikor;
use Livewire\Component;

class Composition extends Component
{
    use RequiresAntikor;

    public array $liste_produits = [];
    public Phytoprep $preparation;

    public function mount($preparation_id): void
    {
        $this->startEdit($preparation_id);
    }

    #[On('composition_edited')]
    public function startEdit($preparation_id): void
    {
        $this->preparation = Phytoprep::findOrFail($preparation_id);
        $this->resetValidation();
        $this->liste_produits = Phytoproduit::pluck('id')->mapWithKeys(fn ($id) => [$id => 0])->all();

        foreach ($this->preparation->produits as $produit) {
            $this->liste_produits[$produit->id] = $produit->pivot->quantite;
        }
    }

    public function closeEdit(): void
    {
        $this->dispatch('composition_closeEdit', preparation_id: $this->preparation->id);
    }

    public function updatedListeProduits($value, $key): void
    {
        $this->resetValidation();
        $this->preparation->saveQuantities([$key => $value], complete: false);
        $this->dispatch('composition_updated', preparation_id: $this->preparation->id);
    }

    public function render()
    {
        return view('livewire.aromaliste.composition', [
            'produits' => Phytoproduit::with(['phytotype', 'phytounite'])->orderBy('name')->get(),
            'types' => Phytotype::all(),
        ]);
    }
}
