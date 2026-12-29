<?php

namespace Tests\Feature;

use App\Livewire\Aliments;
use App\Livewire\Aromaliste\FormationsPreparations;
use App\Livewire\Aromaliste\Preparations;
use App\Livewire\Aromaliste\Produits;
use App\Livewire\Permissions;
use App\Livewire\Roles;
use App\Livewire\StadesRecoltes;
use App\Livewire\TypesAliments;
use App\Livewire\Users;
use App\Models\Aliment;
use App\Models\Alstade;
use App\Models\Altype;
use App\Models\Phytoprep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IntranetRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_merge_preserves_admins_and_permissions_and_assigns_guests(): void
    {
        $legacy = Role::create(['name' => 'webmin']);
        $legacy->givePermissionTo(Permission::create(['name' => 'gestion']));
        Role::findByName('antikor')->givePermissionTo(Permission::create(['name' => 'édition']));
        $admins = User::factory(3)->create();
        $admins[0]->assignRole('webmin');
        $admins[1]->assignRole('antikor');
        $admins[2]->assignRole('webmin', 'antikor');
        $ordinary = User::factory()->create();

        $migration = require database_path('migrations/2026_12_29_000000_merge_intranet_roles.php');
        $migration->up();
        $this->assertDatabaseMissing('roles', ['name' => 'webmin']);
        foreach ($admins as $admin) {
            $this->assertSame(['antikor'], $admin->fresh()->getRoleNames()->all());
            $this->assertTrue($admin->fresh()->hasAllPermissions('gestion', 'édition'));
        }
        $this->assertSame(['invité'], $ordinary->fresh()->getRoleNames()->all());
    }

    public function test_guest_can_browse_without_access_to_admin_pages(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('invité'));
        foreach (['home', 'aroma', 'produits', 'preparations', 'formapreparations', 'formaproduits',
            'front.alim', 'macros.outil', 'front.reproduction', 'qualite-lait', 'formations.index'] as $name) {
            $this->get(route($name))->assertOk()->assertDontSee(route('administration'));
        }
        foreach (['administration', 'users', 'roles', 'permissions', 'aliments', 'types', 'stades',
            'rations', 'oligos.parametres', 'formations.create'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        foreach ([Users::class, Roles::class, Permissions::class] as $component) {
            Livewire::test($component)->assertForbidden();
        }
    }

    public function test_fevec_can_manage_foods_types_and_harvest_stages(): void
    {
        $this->seed();
        $user = User::factory()->create()->assignRole('fevec');
        $this->actingAs($user)->get(route('home'))->assertSee(route('aroma'))->assertDontSee(route('administration'));
        foreach (['aroma', 'produits', 'preparations', 'formapreparations', 'formaproduits', 'qualite-lait', 'types', 'stades'] as $name) {
            $this->get(route($name))->assertOk();
        }
        foreach (['administration', 'users', 'rations', 'oligos.parametres', 'formations.create'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->get(route('front.alim'))->assertSee(route('aliments'));
        $this->get(route('aliments'))->assertOk()->assertSee('Supprimer')->assertSee('Stades de récolte')
            ->assertSee('Nouvel aliment');

        $types = Livewire::test(TypesAliments::class)->set('nouvelItem.nom', 'Type test')
            ->call('store')->assertHasNoErrors();
        $type = Altype::where('nom', 'Type test')->sole();
        $types->call('edit', $type->id)->set('editItem.nom', 'Type modifié')->call('update')->assertHasNoErrors();
        $this->assertSame('Type modifié', $type->fresh()->nom);

        $stages = Livewire::test(StadesRecoltes::class)->set('nouvelItem.nom', 'Stade test')
            ->call('store')->assertHasNoErrors();
        $stage = Alstade::where('nom', 'Stade test')->sole();
        $stages->call('edit', $stage->id)->set('editItem.nom', 'Stade modifié')->call('update')->assertHasNoErrors();
        $this->assertSame('Stade modifié', $stage->fresh()->nom);

        $foods = Livewire::test(Aliments::class)->set('nom', 'Luzerne test')
            ->set('altype_id', $type->id)->set('alstade_id', $stage->id)
            ->set('MS', 85)->set('P', 1.4)->set('Ca', 3.8)->call('create')->assertHasNoErrors();
        $food = Aliment::where('nom', 'Luzerne test')->sole();
        $foods->call('edit', $food->id)->set('nom', 'Luzerne modifiée')->call('store')->assertHasNoErrors();
        $this->assertSame('Luzerne modifiée', $food->fresh()->nom);

        $types->call('destroy', $type->id)->assertHasErrors('delete');
        $stages->call('destroy', $stage->id)->assertHasErrors('delete');
        $this->assertModelExists($food);
        $foods->call('delete', $food->id)->assertHasNoErrors();
        $this->assertModelMissing($food);
        $types->call('destroy', $type->id)->assertHasNoErrors();
        $stages->call('destroy', $stage->id)->assertHasNoErrors();
        $this->assertModelMissing($type);
        $this->assertModelMissing($stage);

        $user->syncRoles('invité');
        $this->get(route('front.alim'))->assertDontSee(route('aliments'));
        Livewire::test(Aliments::class)->assertForbidden();
        Livewire::test(TypesAliments::class)->assertForbidden();
        Livewire::test(StadesRecoltes::class)->assertForbidden();
        $user->syncRoles('antikor');
        $food = Aliment::firstOrFail();
        Livewire::test(Aliments::class)->assertSee('Supprimer')->call('delete', $food->id);
        $this->assertModelMissing($food);
    }

    public static function readerRoles(): array
    {
        return [['invité'], ['fevec']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('readerRoles')]
    public function test_readers_can_view_details_but_cannot_write_phytotherapy(string $role): void
    {
        $this->actingAs(User::factory()->create()->assignRole($role));
        $prep = Phytoprep::create(['name' => 'Essai', 'officiel' => 'Nom officiel']);
        Livewire::test(Preparations::class)->call('showDetails', $prep->id)
            ->assertSee('Composition et matériel')->assertDontSee('Changer la composition')
            ->call('delete', $prep->id)->assertForbidden();
        $this->assertModelExists($prep);
        $this->post(route('composition.update', $prep))->assertForbidden();
        Livewire::test(Produits::class)->assertDontSee('Ajouter')->call('save')->assertForbidden();
        Livewire::test(FormationsPreparations::class)->call('ajoutePreparation', $prep->id)->assertForbidden();
    }

    public function test_last_administrator_cannot_be_removed_or_demoted(): void
    {
        $admin = User::factory()->create()->assignRole('antikor');
        $this->actingAs($admin);
        Livewire::test(Users::class)->call('delete', $admin->id)->assertHasErrors('delete');
        Livewire::test(Users::class)->call('edit', $admin->id)->set('role', 'invité')
            ->call('update')->assertHasErrors('role');
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('profile.destroy'), ['confirmation' => 'SUPPRIMER'])
            ->assertSessionHasErrorsIn('userDeletion', 'confirmation');
        $this->assertTrue($admin->fresh()->hasRole('antikor'));
    }

    public function test_new_account_defaults_to_guest_and_roles_are_exclusive(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('antikor'));
        $form = Livewire::test(Users::class)->set('name', 'Test')->set('email', 'test@example.com')
            ->call('create')->assertHasNoErrors();
        $user = User::where('email', 'test@example.com')->sole();
        $this->assertSame(['invité'], $user->getRoleNames()->all());
        $form->call('edit', $user->id)->set('role', 'webmin')->call('update')->assertHasErrors('role');
        $form->set('role', 'fevec')->call('update')->assertHasNoErrors();
        $this->assertSame(['fevec'], $user->fresh()->getRoleNames()->all());
        $form->call('edit', $user->id)->assertSet('role', 'fevec')
            ->set('role', 'antikor')->call('update')->assertHasNoErrors();
        $this->assertSame(['antikor'], $user->fresh()->getRoleNames()->all());
    }
}
