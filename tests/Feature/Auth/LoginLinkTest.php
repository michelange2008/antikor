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
            ->assertRedirect(route('login.code'))->assertSessionHas('login_code');
        Notification::assertSentTo($user, LoginLink::class);

        return Notification::sent($user, LoginLink::class)->last()->url;
    }

    private function credentials(string $url): array
    {
        $page = $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('matomo')->assertSee('Confirmer la connexion');
        $this->assertGuest();

        return ['id' => (string) $page->viewData('user')->id, 'token' => $page->viewData('token')];
    }

    public function test_email_is_private_and_never_creates_accounts(): void
    {
        $user = User::factory()->create();
        $url = $this->requestLink($user);
        $page = $this->get(route('login.code'))->assertOk()->assertSee('one-time-code')->getContent();
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/login/link/', $url);
        $this->assertStringNotContainsString($user->email, $url);
        $this->post(route('login.link.send'), ['link_email' => 'unknown@example.test'])
            ->assertRedirect(route('login.code'));
        $this->assertSame($page, $this->get(route('login.code'))->getContent());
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
            ->assertCookieMissing(Auth::guard('web')->getRecallerName())
            ->assertSessionMissing('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->post(route('login.link.confirm'), $data)->assertSessionHasErrors('link_email');
        $this->assertGuest();
    }

    public function test_email_login_can_remember_the_device_for_thirty_days(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $data = $this->credentials($this->requestLink($user));
        $response = $this->post(route('login.link.confirm'), $data + ['remember' => 'on'])
            ->assertSessionHas('auth.expires', now()->addDays(30)->timestamp);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(now()->addDays(30)->timestamp,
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

    public function test_code_logs_in_once_and_invalidates_the_link(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $url = $this->requestLink($user);
        $pending = session('login_code');
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/D', $code);

        $this->post(route('login.code.verify'), ['code' => $code, 'remember' => 'on'])
            ->assertRedirect(RouteServiceProvider::HOME)
            ->assertSessionHas('auth.expires', now()->addDays(30)->timestamp)
            ->assertSessionMissing('login_code')->assertSessionMissing('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->get($url)->assertRedirect(route('login'));
        $this->withSession(['login_code' => $pending])
            ->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_link_invalidates_the_code_in_the_original_browser(): void
    {
        $user = User::factory()->create();
        $data = $this->credentials($this->requestLink($user));
        $pending = session('login_code');
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        session()->flush();
        $this->post(route('login.link.confirm'), $data)->assertRedirect(RouteServiceProvider::HOME);
        $this->post('/logout');
        $this->withSession(['login_code' => $pending])
            ->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_five_wrong_codes_block_code_login_but_leave_the_link_available(): void
    {
        $user = User::factory()->create();
        $url = $this->requestLink($user);
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        $wrong = $code === '000000' ? '000001' : '000000';
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('login.code.verify'), ['code' => $wrong])
                ->assertRedirect(route($i === 5 ? 'login' : 'login.code'));
        }

        $this->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('link_email');
        $this->assertGuest();
        $this->post(route('login.link.confirm'), $this->credentials($url))->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticatedAs($user);
    }

    public function test_code_requires_original_session_and_expires_with_link(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user);
        $pending = session('login_code');
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        session()->flush();
        $this->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('link_email');
        $this->travel(11)->minutes();
        $this->withSession(['login_code' => $pending])
            ->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_allows_retry_and_respects_the_unchecked_remember_option(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user);
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        $this->post(route('login.code.verify'), ['code' => '12345'])->assertSessionHasErrors('code');
        $this->post(route('login.code.verify'), ['code' => $code === '000000' ? '000001' : '000000'])
            ->assertSessionHasErrors('code');
        $this->post(route('login.code.verify'), ['code' => $code])
            ->assertCookieMissing(Auth::guard('web')->getRecallerName())
            ->assertSessionMissing('auth.expires');
        $this->assertAuthenticatedAs($user);
    }

    public function test_new_mail_supersedes_the_previous_code_even_in_the_previous_session(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user);
        $previous = session('login_code');
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        $this->requestLink($user);
        $this->withSession(['login_code' => $previous])
            ->post(route('login.code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_rate_limit_displays_wait_and_preserves_last_code(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        for ($i = 0; $i < 3; $i++) {
            $this->requestLink($user);
        }
        $pending = session('login_code');
        $code = Notification::sent($user, LoginLink::class)->last()->code;
        $this->travel(9)->minutes();
        $this->post(route('login.link.send'), ['link_email' => $user->email])
            ->assertRedirect(route('login'))->assertSessionHasErrors('link_email')
            ->assertSessionHas('login_code', $pending);
        $this->get(route('login'))->assertSee('Aucun nouvel envoi')->assertSee('1 min 00 s')
            ->assertSee('Saisir le dernier code reçu');
        Notification::assertCount(3);
        $this->post(route('login.code.verify'), ['code' => $code])->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticatedAs($user);
    }

    public function test_limit_applies_to_unknown_addresses_and_expires_after_ten_minutes(): void
    {
        $user = User::factory()->create();
        foreach ([$user->email, 'unknown@example.test'] as $email) {
            for ($i = 0; $i < 3; $i++) {
                $this->post(route('login.link.send'), ['link_email' => $email])->assertRedirect(route('login.code'));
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
