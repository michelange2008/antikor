<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhytoprepController;
use App\Livewire\Aliments;
use App\Livewire\Aromaliste\Preparations;
use App\Livewire\Aromaliste\PreparationsListe;
use App\Livewire\Aromaliste\Produits;
use App\Livewire\Aromaliste\Composition;
use App\Livewire\Aromaliste\FormationsPreparations;
use App\Livewire\Aromaliste\FormationsProduits;
use App\Livewire\Formations\FormationCreate;
use App\Livewire\Formations\FormationEdit;
use App\Livewire\Formations\FormationIndex;
use App\Livewire\Formations\FormationShow;
use App\Livewire\Joker;
use App\Livewire\JokerAdmin;
use App\Livewire\Macros;
use App\Livewire\Oligos;
use App\Livewire\OligosParametres;
use App\Livewire\Dosages;
use App\Livewire\Roles;
use App\Livewire\Permissions;
use App\Livewire\Rations;
use App\Livewire\StadesRecoltes;
use App\Livewire\TypesAliments;
use App\Livewire\Users;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [FrontController::class, 'index'])->name('front.index');

Route::livewire('/formations', FormationIndex::class)->name('formations.index');
Route::livewire('/formations/{formation}', FormationShow::class)->name('formations.show');

Route::get('/parasitisme', [FrontController::class, 'parasitisme'])->name('front.parasitisme');

Route::get('/reproduction', [FrontController::class, 'reproduction'])->name('front.reproduction');
Route::get('/antikor', [FrontController::class, 'antikor'])->name('front.antikor');

Route::get('/alim', [FrontController::class, 'alim'])->name('front.alim');
Route::prefix('/oligovitamines')->group(function () {
    Route::livewire('', Oligos::class)->name('oligos.outil');
    Route::get('/avertissement', [FrontController::class, 'avertissement'])->name('oligos.avertissement');
    Route::livewire('/parametres', OligosParametres::class)
        ->middleware(['auth', 'role:antikor'])
        ->name('oligos.parametres');
    Route::livewire('/dosages', Dosages::class)->name('oligos.dosages');
});
Route::livewire('/macroéléments', Macros::class)->name('macros.outil');



Route::redirect('/dashboard', '/intranet/home')->name('dashboard');

Route::prefix('/intranet')->middleware('auth', 'verified')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/qualite-du-lait', [HomeController::class, 'qualiteLait'])->name('qualite-lait');
    Route::middleware('role:'.implode('|', User::FOOD_EDITORS))->group(function () {
        Route::livewire('/aliments', Aliments::class)->name('aliments');
        Route::livewire('/types', TypesAliments::class)->name('types');
        Route::livewire('/stades', StadesRecoltes::class)->name('stades');
    });

    Route::middleware('role:'.implode('|', User::INTRANET_ROLES))->group(function () {
        Route::get('/aroma', [HomeController::class, 'aroma'])->name('aroma');
        Route::livewire('/produits', Produits::class)->name('produits');
        Route::livewire('/preparations', Preparations::class)->name('preparations');
        Route::livewire('/formations-produits', FormationsProduits::class)->name('formaproduits');
        Route::livewire('formation-préparations', FormationsPreparations::class)->name('formapreparations');
    });

    Route::middleware('role:antikor')->group(function () {
        // Gestion des formations
        Route::livewire('/formations/create', FormationCreate::class)->name('formations.create');
        Route::livewire('/formations/edit/{formation}', FormationEdit::class)->name('formations.edit');

        Route::livewire('/composition/{preparation_id}', Composition::class)->name('composition');
        Route::get('/preparation/composition/{preparation}', [PhytoprepController::class, 'edit'])->name('composition.edit');
        Route::post('/preparation/composition/{preparation}', [PhytoprepController::class, 'update'])->name('composition.update');

        Route::redirect('/administrations', '/intranet/administration');
        Route::view('/administration', 'administration')->name('administration');
        Route::livewire('/utilisateurs', Users::class)->name('users');
        Route::livewire('/roles', Roles::class)->name('roles');
        Route::livewire('/permissions', Permissions::class)->name('permissions');
        Route::livewire('/rations', Rations::class )->name('rations');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::middleware(config('passkeys.management_middleware'))->group(function () {
        Route::view('/profile/passkeys', 'profile.passkeys')->name('profile.passkeys');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

require __DIR__ . '/auth.php';
