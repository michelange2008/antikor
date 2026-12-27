<?php

namespace Tests\Feature\Auth;

use App\Livewire\Users;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_webmin_can_create_accounts(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Livewire::test(Users::class)->assertForbidden();

        $admin->assignRole(Role::create(['name' => 'webmin']));
        $role = Role::create(['name' => 'antikor']);
        $this->get(route('users'))->assertOk();
        Livewire::test(Users::class)
            ->set('name', 'Test')
            ->set('email', 'test@example.com')
            ->set('password', 'secret-test')
            ->set('password_confirmation', 'secret-test')
            ->set('rolesUser', [$role->id])
            ->call('create')->assertHasNoErrors()
            ->assertSet('password', '')->assertSet('password_confirmation', '');

        $created = User::where('email', 'test@example.com')->sole();
        $this->assertTrue($created->hasRole('antikor'));
        $this->assertTrue(Hash::check('secret-test', $created->password));
        $this->assertAuthenticatedAs($admin);
    }
}
