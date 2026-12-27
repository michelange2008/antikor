<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_a_valid_sanctum_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonMissingPath('password');
    }

    public function test_only_antikor_can_open_the_oligo_settings(): void
    {
        $this->get(route('oligos.outil'))->assertOk();
        $url = route('oligos.parametres');
        $this->get($url)->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get($url)->assertForbidden();

        $user->assignRole(Role::create(['name' => 'antikor']));
        $this->actingAs($user)->get($url)->assertOk();
    }
}
