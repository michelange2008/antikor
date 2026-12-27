<?php

namespace App\Http\Controllers;

use App\Traits\LitJson;

class FrontController extends Controller
{
    use LitJson;

    public function index()
    {
        return view('welcome', ['datas' => $this->litJson('welcome')]);
    }

    public function parasitisme()
    {
        return view('parasito');
    }

    public function alim()
    {
        return view('alim');
    }

    public function reproduction()
    {
        return view('repro.cycle-ovarien');
    }

    public function antikor()
    {
        return view('antikor.antikor-index', [
            'datas' => $this->litJson('antikor'),
            'equipe' => config('antikor'),
        ]);
    }

    public function avertissement()
    {
        return view('avertissement');
    }
}
