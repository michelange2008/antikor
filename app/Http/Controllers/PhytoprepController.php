<?php

namespace App\Http\Controllers;

use App\Models\Phytoprep;
use App\Models\Phytoproduit;
use App\Models\Phytotype;
use Illuminate\Http\Request;

class PhytoprepController extends Controller
{
    public function edit(Phytoprep $preparation)
    {
        return view('preparations.composition-edit', [
            'preparation' => $preparation->load('produits'),
            'produits' => Phytoproduit::with(['phytotype', 'phytounite'])->orderBy('name')->get(),
            'types' => Phytotype::all(),
        ]);
    }

    public function update(Request $request, Phytoprep $preparation)
    {
        $data = $request->validate(['quantites' => ['required', 'array']]);
        $preparation->saveQuantities($data['quantites'], complete: true);

        return back()->with('message', 'La composition de la préparation a été enregistrée.');
    }
}
