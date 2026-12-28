<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Passkey;
use Tests\TestCase;

class PasskeysTest extends TestCase
{
    use RefreshDatabase;

    public function test_passkey_pages_load_their_own_script_without_analytics(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('matomo')
            ->assertSee('src="'.\Illuminate\Support\Facades\Vite::asset('resources/js/passkeys.js').'"', false);
        $this->actingAs(User::factory()->create())
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('profile.passkeys'))->assertOk()
            ->assertSee('Ajouter une clé d’accès')->assertDontSee('matomo')
            ->assertSee('src="'.\Illuminate\Support\Facades\Vite::asset('resources/js/passkeys.js').'"', false);
    }

    public function test_login_needs_no_username_and_requires_user_verification(): void
    {
        $this->get('/login')->assertSee('Se connecter avec une clé')->assertSee('30 jours');
        $this->getJson(route('passkey.login-options'))->assertOk()
            ->assertJsonPath('options.userVerification', 'required')
            ->assertJsonPath('options.rpId', parse_url(config('app.url'), PHP_URL_HOST))
            ->assertSessionHas('passkey.verification_options');

        $this->postJson(route('passkey.login'), [])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_only_recently_confirmed_users_can_register_keys(): void
    {
        $this->getJson(route('passkey.registration-options'))->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile.passkeys'))->assertRedirect(route('password.confirm'));
        $this->getJson(route('passkey.registration-options'))->assertStatus(423);
        $this->post(route('password.confirm'), ['password' => 'password'])
            ->assertRedirect(route('profile.passkeys'));
        $this->getJson(route('passkey.registration-options'))->assertOk()
            ->assertJsonPath('options.user.name', $user->email)
            ->assertJsonPath('options.authenticatorSelection.residentKey', 'required')
            ->assertJsonPath('options.authenticatorSelection.userVerification', 'required');
        $this->travel(6)->minutes();
        $this->postJson(route('passkey.store'), [])->assertStatus(423);
    }

    public function test_only_owner_can_list_and_revoke_a_key_after_confirmation(): void
    {
        $owner = User::factory()->create();
        $key = $this->key($owner);
        $url = route('passkey.destroy', $key);
        $this->actingAs($owner)->deleteJson($url)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->actingAs(User::factory()->create())->get(route('profile.passkeys'))
            ->assertOk()->assertDontSee($key->name);
        $this->deleteJson($url)->assertForbidden();
        $this->actingAs($owner)->get(route('profile.passkeys'))->assertSee($key->name);
        $this->deleteJson($url)->assertOk();
        $this->assertModelMissing($key);
    }

    public function test_revoking_a_key_ends_its_active_session(): void
    {
        $user = User::factory()->create();
        $key = $this->key($user);
        $this->actingAs($user)->withSession(['auth.passkey_id' => $key->id])
            ->get('/profile')->assertOk();
        $key->delete();
        $this->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_remember_is_optional(): void
    {
        $name = Auth::guard('web')->getRecallerName();
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertCookieMissing($name)->assertSessionMissing('auth.expires');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_explicit_logout_removes_persistence(): void
    {
        $user = User::factory()->create();
        $name = Auth::guard('web')->getRecallerName();
        $cookie = $this->post('/login', [
            'email' => $user->email, 'password' => 'password', 'remember' => 'on',
        ])->getCookie($name);

        app('cookie')->flushQueuedCookies();
        $this->withCookie($name, $cookie->getValue())->post('/logout')
            ->assertCookieExpired($name)->assertSessionMissing('auth.expires');
        $this->assertGuest();
        Auth::forgetGuards();
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_remember_cookie_and_active_session_have_the_same_fixed_deadline(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $name = Auth::guard('web')->getRecallerName();
        $expires = now()->addDays(30)->timestamp;
        $response = $this->post('/login', [
            'email' => $user->email, 'password' => 'password', 'remember' => 'on',
        ])->assertSessionHas('auth.expires', $expires);

        $cookie = $response->getCookie($name);
        $this->assertSame($expires, $cookie->getExpiresTime());
        $this->assertTrue($cookie->isHttpOnly());

        // Simuler la fin de la session courte, puis le retour du navigateur.
        session()->flush();
        Auth::forgetGuards();
        app('cookie')->flushQueuedCookies();
        $this->travel(29)->days();
        $this->withCookie($name, $cookie->getValue())->get('/profile')
            ->assertOk()->assertSessionHas('auth.expires', $expires)
            ->assertSessionMissing('auth.password_confirmed_at')->assertCookieMissing($name);

        $this->travel(1)->day();
        $this->get('/profile')->assertRedirect(route('login'))->assertCookieExpired($name);
        $this->assertGuest();
    }

    private function key(User $user): Passkey
    {
        return $user->passkeys()->create([
            'name' => 'Clé de test', 'credential_id' => 'test', 'credential' => [],
        ]);
    }
}
