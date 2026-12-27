<?php

namespace Tests\Feature;

use App\Livewire\Aromaliste\Produits;
use App\Livewire\Formations\FormationCreate;
use App\Livewire\Formations\FormationIndex;
use App\Livewire\Formations\FormationMainEdit;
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
        Livewire::test(Produits::class)->assertForbidden();
        Livewire::test(FormationCreate::class)->assertForbidden();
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

    public function test_edit_keeps_the_existing_icon_and_renders_an_empty_programme(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'antikor']));
        $this->actingAs($user);
        $formation = $this->formation();

        $this->get(route('formations.edit', $formation))
            ->assertOk()->assertSee('wire:model.live.blur="form.name"', false);

        Livewire::test(FormationMainEdit::class, ['formation' => $formation])
            ->set('form.name', 'Formation modifiée')
            ->assertHasNoErrors();

        $this->assertSame('Formation modifiée', $formation->refresh()->name);
        $this->assertSame('test.svg', $formation->icone);
    }

    public function test_creation_requires_an_icon(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'antikor']));
        $this->actingAs($user);

        Livewire::test(FormationCreate::class)
            ->call('create')
            ->assertHasErrors(['formation.icone' => 'required']);
    }

    public function test_catalogue_loads_relations_in_three_queries_even_with_multiple_formations(): void
    {
        $formation = $this->formation();
        $formation->replicate()->save();
        $formation->replicate()->save();
        DB::enableQueryLog();
        $this->get(route('formations.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(3, array_filter($queries, fn ($query) =>
            preg_match('/from ["`]*(formations|especes|durees)["`]*\b/i', $query['query'])
        ));
    }
}
