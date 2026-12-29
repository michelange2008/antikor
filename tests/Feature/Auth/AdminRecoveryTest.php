<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\LoginLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'webmin']));

        return $admin;
    }

    private function issue(User $admin): string
    {
        $this->assertSame(0, Artisan::call('antikor:secours', ['email' => $admin->email]));
        $url = trim(collect(explode("\n", trim(Artisan::output())))->last());
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/login/link/'.$admin->id.'/secours-', $url);

        return $url;
    }

    public function test_unknown_and_non_admin_accounts_are_refused(): void
    {
        $ordinary = User::factory()->create();
        foreach (['absent@example.test', $ordinary->email] as $email) {
            $this->artisan('antikor:secours', ['email' => $email])->assertFailed();
        }
        $this->assertDatabaseCount('users', 1);
    }

    public function test_recovery_needs_no_mail_and_cannot_be_remembered_or_replayed(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $first = $this->issue($admin);
        $url = $this->issue($admin);
        $this->get($first)->assertRedirect(route('login'));
        app(LoginLinks::class)->issue($admin);
        $this->get($url)->assertOk()->assertDontSee('remember_me')->assertDontSee('requestSubmit()')->assertSee('Confirmer la connexion');
        $data = ['id' => (string) $admin->id, 'token' => basename($url), 'remember' => true];
        $this->post(route('login.link.confirm'), $data)->assertRedirect(route('home'))
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($admin);
        $this->get(route('profile.passkeys'))->assertOk();
        $this->post('/logout');
        $this->post(route('login.link.confirm'), $data)->assertSessionHasErrors('link_email');
        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_recovery_expires_or_stops_when_role_is_removed(): void
    {
        $admin = $this->admin();
        $url = $this->issue($admin);
        $this->travel(11)->minutes();
        $this->get($url)->assertRedirect(route('login'));
        $url = $this->issue($admin);
        $admin->removeRole('webmin');
        $this->post(route('login.link.confirm'), [
            'id' => (string) $admin->id, 'token' => basename($url),
        ])->assertSessionHasErrors('link_email');
        $this->assertGuest();
    }
}
