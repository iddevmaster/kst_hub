<?php

namespace Tests\Feature\Sso;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoProfileLockTest extends TestCase
{
    use RefreshDatabase, SsoTestHelpers;

    private function ssoSession(string $source): array
    {
        return ['sso' => ['source' => $source, 'access_token' => 'acc', 'checked_at' => time(), 'last_ok_at' => time()]];
    }

    /** Every way the profile page can change the account. */
    private function assertProfileClosed(): void
    {
        $this->get(route('profile.edit'))->assertForbidden();
        $this->patch(route('profile.update'), ['name' => 'Changed', 'email' => 'changed'])->assertForbidden();
        $this->post(route('icon.update'), ['action' => '0'])->assertForbidden();
        $this->delete(route('profile.destroy'), ['password' => 'secret-password'])->assertForbidden();
        $this->put(route('password.update'), [
            'current_password' => 'secret-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertForbidden();
    }

    public function test_subscription_login_cannot_use_the_profile(): void
    {
        $user = $this->makeUser(['username' => '1000000000001', 'sso_source' => 'subscription']);
        $this->actingAs($user)->withSession($this->ssoSession('subscription'));

        $this->assertProfileClosed();
        $this->assertSame('1000000000001', $user->fresh()->username);
    }

    public function test_idrives_login_without_a_tagged_account_cannot_use_the_profile(): void
    {
        // The shared staff account signs in through SSO but has no sso_source.
        $user = $this->makeUser(['username' => 'iddriverstaff']);
        $this->actingAs($user)->withSession($this->ssoSession('idrives'));

        $this->assertProfileClosed();
        $this->assertSame('iddriverstaff', $user->fresh()->username);
    }

    public function test_sso_account_stays_locked_when_the_session_lost_its_source(): void
    {
        $this->actingAs($this->makeUser(['sso_source' => 'subscription']));

        $this->assertProfileClosed();
    }

    public function test_password_login_keeps_the_profile(): void
    {
        $this->actingAs($this->makeUser())->get(route('profile.edit'))->assertOk();
    }

    public function test_menu_hides_the_profile_link_for_sso_logins(): void
    {
        $html = (string) $this->actingAs($this->makeUser(['sso_source' => 'subscription']))
            ->withSession($this->ssoSession('subscription'))->view('layouts.mainNav');

        $this->assertStringNotContainsString('href="' . route('profile.edit') . '"', $html);
    }

    public function test_menu_shows_the_profile_link_for_password_logins(): void
    {
        $html = (string) $this->actingAs($this->makeUser())->view('layouts.mainNav');

        // Desktop dropdown and mobile menu.
        $this->assertSame(2, substr_count($html, 'href="' . route('profile.edit') . '"'));
    }

    public function test_certificates_are_in_the_desktop_and_mobile_menus(): void
    {
        $html = (string) $this->actingAs($this->makeUser())->view('layouts.mainNav');

        $this->assertSame(2, substr_count($html, 'href="' . route('certificates.mine') . '"'));
        $this->assertStringNotContainsString('href="' . route('certificates.manage') . '"', $html);
    }

    public function test_admins_get_certificate_management_in_both_menus(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $admin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']));

        $html = (string) $this->actingAs($admin)->view('layouts.mainNav');

        $this->assertSame(2, substr_count($html, 'href="' . route('certificates.manage') . '"'));
    }
}
