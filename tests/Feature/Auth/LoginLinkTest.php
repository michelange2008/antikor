<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\LoginLink;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoginLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function requestLink(User $user): string
    {
        $this->post(route('login.link.send'), ['link_email' => $user->email])
            ->assertRedirect(route('login'))->assertSessionHas('status');
        Notification::assertSentTo($user, LoginLink::class);

        return Notification::sent($user, LoginLink::class)->last()->url;
    }

    private function credentials(string $url): array
    {
        $page = $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertDontSee('matomo')->assertDontSee('remember_me')
            ->assertDontSee('Confirmer la connexion')->assertSee('requestSubmit()');
        $this->assertGuest();

        return ['id' => (string) $page->viewData('user')->id, 'token' => $page->viewData('token')];
    }

    public function test_email_is_private_and_never_creates_accounts(): void
    {
        $user = User::factory()->create();
        $url = $this->requestLink($user);
        $page = $this->get(route('login'))->assertOk()->assertSee('vous recevrez un lien')->getContent();
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/login/link/', $url);
        $this->assertStringNotContainsString($user->email, $url);
        $this->post(route('login.link.send'), ['link_email' => 'unknown@example.test'])
            ->assertRedirect(route('login'));
        $this->assertSame($page, $this->get(route('login'))->getContent());
        Notification::assertCount(1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_link_can_be_previewed_but_redeemed_only_once(): void
    {
        $user = User::factory()->create();
        $url = $this->requestLink($user);
        $this->get($url)->assertOk();
        session()->flush();
        $data = $this->credentials($url);
        $this->post(route('login.link.confirm'), $data)->assertRedirect(RouteServiceProvider::HOME)
            ->assertCookie(Auth::guard('web')->getRecallerName())
            ->assertSessionHas('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->post(route('login.link.confirm'), $data)->assertSessionHasErrors('link_email');
        $this->assertGuest();
    }

    public function test_email_login_always_opens_home_and_remembers_the_device_for_ninety_days(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $data = $this->credentials($this->requestLink($user));
        $response = $this->withSession(['url.intended' => route('profile.edit')])
            ->post(route('login.link.confirm'), $data)
            ->assertRedirect(route('home'))->assertSessionMissing('url.intended')
            ->assertSessionHas('auth.expires', now()->addDays(90)->timestamp);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(now()->addDays(90)->timestamp,
            $response->getCookie(Auth::guard('web')->getRecallerName())->getExpiresTime());
    }

    public function test_new_request_and_expiry_invalidate_previous_links(): void
    {
        $user = User::factory()->create();
        $first = $this->credentials($this->requestLink($user));
        $second = $this->credentials($this->requestLink($user));
        $this->post(route('login.link.confirm'), $first)->assertSessionHasErrors('link_email');
        $this->travel(11)->minutes();
        $this->post(route('login.link.confirm'), $second)->assertSessionHasErrors('link_email');
        $this->assertGuest();
    }

    public function test_changed_credentials_or_modified_token_prevent_login(): void
    {
        $user = User::factory()->create();
        $data = $this->credentials($this->requestLink($user));
        $this->post(route('login.link.confirm'), ['token' => str_repeat('x', 64)] + $data)
            ->assertSessionHasErrors('link_email');
        $user->update(['email' => 'changed@example.test']);
        $this->post(route('login.link.confirm'), $data)->assertSessionHasErrors('link_email');
        $this->assertGuest();
    }

    public function test_rate_limit_displays_wait_and_preserves_last_link(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        for ($i = 0; $i < 3; $i++) {
            $url = $this->requestLink($user);
        }
        $this->travel(9)->minutes();
        $this->post(route('login.link.send'), ['link_email' => $user->email])
            ->assertRedirect(route('login'))->assertSessionHasErrors('link_email');
        $this->get(route('login'))->assertSee('Aucun nouvel envoi')->assertSee('1 min 00 s');
        Notification::assertCount(3);
        $this->post(route('login.link.confirm'), $this->credentials($url))->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticatedAs($user);
    }

    public function test_limit_applies_to_unknown_addresses_and_expires_after_ten_minutes(): void
    {
        $user = User::factory()->create();
        foreach ([$user->email, 'unknown@example.test'] as $email) {
            for ($i = 0; $i < 3; $i++) {
                $this->post(route('login.link.send'), ['link_email' => $email])->assertRedirect(route('login'));
            }
            $this->post(route('login.link.send'), ['link_email' => $email])
                ->assertRedirect(route('login'))->assertSessionHasErrors('link_email');
        }
        Notification::assertCount(3);
        $this->travel(10)->minutes();
        $this->requestLink($user);
        Notification::assertCount(4);
    }
}
