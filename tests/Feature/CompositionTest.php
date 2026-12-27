<?php

namespace Tests\Feature;

use App\Livewire\Aromaliste\Composition;
use App\Models\Phytoprep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompositionTest extends TestCase
{
    use RefreshDatabase;

    private Phytoprep $prep;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'antikor']));
        $this->actingAs($user);
        DB::table('phytotypes')->insert([
            'id' => 1, 'name' => 'Type', 'abbreviation' => 'T', 'icone' => 'type.svg', 'couleur' => 'red',
        ]);
        DB::table('phytounites')->insert(['id' => 1, 'name' => 'Gramme', 'abbreviation' => 'g']);
        foreach ([1, 2] as $id) {
            DB::table('phytoproduits')->insert([
                'id' => $id, 'name' => "Produit $id", 'phytotype_id' => 1, 'phytounite_id' => 1,
            ]);
        }
        $this->prep = Phytoprep::create(['name' => 'Essai']);
        $this->prep->produits()->attach([1 => ['quantite' => 4], 2 => ['quantite' => 2]]);
    }

    private function quantities(): array
    {
        return $this->prep->produits()->orderBy('phytoproduits.id')->get()
            ->mapWithKeys(fn ($product) => [$product->id => (float) $product->pivot->quantite])->all();
    }

    public function test_incomplete_or_invalid_submission_preserves_the_composition(): void
    {
        $url = route('composition.update', $this->prep);
        $this->get(route('composition.edit', $this->prep))->assertOk()->assertSee('quantites[1]');
        foreach ([[], [1 => 0], [1 => 0, 3 => 2], [1 => 0, 2 => ''], [1 => -1, 2 => 0], [1 => '1.234', 2 => 0]] as $data) {
            $this->post($url, ['quantites' => $data])->assertSessionHasErrors();
            $this->assertSame([1 => 4.0, 2 => 2.0], $this->quantities());
        }
    }

    public function test_complete_submission_and_explicit_removal(): void
    {
        $url = route('composition.update', $this->prep);
        $this->post($url, ['quantites' => [2 => 0, 1 => '1.25']])->assertSessionHasNoErrors();
        $this->assertSame([1 => 1.25], $this->quantities());
        $this->post($url, ['quantites' => [1 => 0, 2 => 0]])->assertSessionHasNoErrors();
        $this->assertSame([], $this->quantities());
    }

    public function test_live_edit_only_changes_the_selected_product(): void
    {
        $editor = Livewire::test(Composition::class, ['preparation_id' => $this->prep->id]);
        $editor->set('liste_produits.1', '')->assertHasErrors();
        $this->assertSame([1 => 4.0, 2 => 2.0], $this->quantities());
        $editor->set('liste_produits.1', '1.25')->assertHasNoErrors();
        $this->assertSame([1 => 1.25, 2 => 2.0], $this->quantities());
        $editor->set('liste_produits.2', '0')->assertHasNoErrors();
        $this->assertSame([1 => 1.25], $this->quantities());
    }
}
