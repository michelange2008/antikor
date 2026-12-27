<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class Phytoprep extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $guarded = [];

    public function produits()
    {
        return $this->belongsToMany(Phytoproduit::class)->withPivot('quantite');
    }

    public function saveQuantities(array $quantites, bool $complete): void
    {
        abort_unless(auth()->user()?->hasRole('antikor'), 403);

        Validator::make(['quantites' => $quantites], [
            'quantites' => ['required', 'array'],
            'quantites.*' => ['bail', 'required', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
        ], [
            'quantites.*.*' => 'Indiquez une quantité entre 0 et 999999,99 avec deux décimales au maximum.',
        ])->validate();

        DB::transaction(function () use ($quantites, $complete) {
            self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $ids = Phytoproduit::pluck('id')->all();
            $submitted = array_keys($quantites);
            if (array_diff($submitted, $ids) || ($complete && array_diff($ids, $submitted))) {
                throw ValidationException::withMessages([
                    'quantites' => 'La liste des produits est incomplète ou a changé. Rechargez la page.',
                ]);
            }

            // Seul un zéro explicite retire un produit. Les autres associations restent intactes.
            $values = collect($quantites)->filter(fn ($quantity) => $quantity > 0);
            $this->produits()->syncWithoutDetaching(
                $values->map(fn ($quantity) => ['quantite' => $quantity])->all()
            );
            $remove = array_diff($submitted, $values->keys()->all());
            if ($remove) {
                $this->produits()->detach($remove);
            }
        });

        $this->unsetRelation('produits');
    }

    public function formations() : BelongsToMany {
        return $this->belongsToMany(Formation::class);
    }
}
