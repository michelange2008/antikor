<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\LoginLink;
use App\Services\LoginLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_email_links_and_passkeys_are_offered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Recevoir un lien de connexion')
            ->assertSee('Se connecter avec une clé')->assertDontSee('password')->assertDontSee('code à six chiffres');
        $this->post('/login', ['email' => 'test@example.test', 'password' => 'password'])->assertStatus(405);
        foreach (['/forgot-password', '/reset-password', '/login/code', '/confirm-password'] as $url) {
            $this->post($url)->assertNotFound();
            $this->get($url)->assertNotFound();
        }
        $this->put('/password')->assertNotFound();
        $this->assertGuest();
    }

    public function test_desktop_firefox_on_linux_retains_email_and_revocation(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/145.0')
            ->get('/login')->assertSee('Recevoir un lien')->assertDontSee('Se connecter avec une clé');
        $user = User::factory()->create();
        $user->passkeys()->create(['name' => 'Téléphone', 'credential_id' => 'test', 'credential' => []]);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->get('/profile/passkeys')->assertSee('Révoquer')->assertDontSee('Ajouter une clé');
    }

    public function test_sensitive_actions_require_a_recent_confirmation_for_the_current_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->patchJson('/profile', ['email' => 'changed@example.test'])->assertStatus(423);
        $this->deleteJson('/profile', ['confirmation' => 'SUPPRIMER'])->assertStatus(423);
        $this->get('/profile/passkeys')->assertRedirect(route('identity.confirm'));
        $this->get(route('identity.confirm'))->assertOk()->assertDontSee('type="password"', false);
        $this->post(route('login.link.send'), ['link_email' => $other->email])->assertRedirect(route('identity.confirm'));
        Notification::assertNotSentTo($other, LoginLink::class);
        $url = Notification::sent($user, LoginLink::class)->sole()->url;
        $this->post(route('login.link.confirm'), ['id' => (string) $user->id, 'token' => basename($url)])
            ->assertRedirect(route('profile.passkeys'));
        $this->get('/profile/passkeys')->assertOk();
        $this->travel(6)->minutes();
        $this->get('/profile/passkeys')->assertRedirect(route('identity.confirm'));
    }

    public function test_another_accounts_link_cannot_switch_or_confirm_the_session(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $url = app(LoginLinks::class)->issue($other);
        $this->actingAs($user)->get($url)->assertRedirect(route('identity.confirm'));
        $this->post(route('login.link.confirm'), ['id' => (string) $other->id, 'token' => basename($url)])
            ->assertSessionMissing('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($user);
    }
}
