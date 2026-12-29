<?php

namespace App\Http\Controllers;

use App\Models\Formation;

class HomeController extends Controller
{
    public function index()
    {
        return view('home');
    }

    public function qualiteLait()
    {
        $formations = Formation::whereLike('name', '%mamelle%')
            ->orWhereLike('name', '%mammite%')
            ->orWhereLike('name', '%qualité du lait%')
            ->orWhereLike('contexte', '%qualité du lait%')
            ->orderBy('name')->get();

        return view('qualite-lait', compact('formations'));
    }

    public function aroma()
    {
        return view('aroma');
    }
}
