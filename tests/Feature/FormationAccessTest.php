<?php

namespace Tests\Feature;

use App\Livewire\Formations\FormationIndex;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FormationAccessTest extends TestCase
{
    use RefreshDatabase;

    private function formation(): Formation
    {
        return Formation::create([
            'name' => 'Formation témoin',
            'icone' => 'test.svg',
            'duree_id' => DB::table('durees')->insertGetId(['nom' => 'Jour']),
            'stagiaire_id' => DB::table('stagiaires')->insertGetId(['nom' => 'Groupe']),
            'intervenant_id' => DB::table('intervenants')->insertGetId(['nom' => 'Intervenant']),
        ]);
    }

    public function test_guest_can_read_but_cannot_delete(): void
    {
        $formation = $this->formation();
        Livewire::test(FormationIndex::class)
            ->assertSee($formation->name)
            ->assertDontSee('Supprimer la formation')
            ->call('delete', $formation->id)->assertForbidden();
        $this->assertModelExists($formation);
    }

    public function test_account_without_role_cannot_manage_content(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('formations.create'))->assertForbidden();
        $this->get(route('produits'))->assertForbidden();
        $formation = $this->formation();
        Livewire::test(FormationIndex::class)
            ->assertDontSee('Supprimer la formation')
            ->call('delete', $formation->id)->assertForbidden();
        $this->assertModelExists($formation);
    }

    public function test_antikor_can_delete_but_cannot_administer_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'antikor']));
        $this->actingAs($user);
        $this->get(route('users'))->assertForbidden();
        $formation = $this->formation();
        Livewire::test(FormationIndex::class)
            ->assertSee('Supprimer la formation')
            ->call('delete', $formation->id)->assertOk();
        $this->assertModelMissing($formation);
    }
}
