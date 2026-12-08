<?php

namespace Tests\Feature\Sso;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoPortalLinkTest extends TestCase
{
    use RefreshDatabase, SsoTestHelpers;

    private const OLD_PORTAL = 'href="https://sso.trainingzenter.com/"';
    private const NEW_PORTAL = 'href="https://sso.test"';

    private function navHtml(array $session): string
    {
        config(['services.sso_subscription.host' => 'https://sso.test/']);

        return (string) $this->actingAs($this->makeUser())->withSession($session)->view('layouts.mainNav');
    }

    public function test_subscription_login_links_back_to_the_new_sso(): void
    {
        $html = $this->navHtml(['sso' => ['source' => 'subscription']]);

        // Desktop dropdown and mobile menu.
        $this->assertSame(2, substr_count($html, self::NEW_PORTAL));
        $this->assertStringNotContainsString(self::OLD_PORTAL, $html);
    }

    public function test_idrives_login_still_links_back_to_the_old_sso(): void
    {
        $html = $this->navHtml(['sso' => ['source' => 'idrives']]);

        $this->assertSame(2, substr_count($html, self::OLD_PORTAL));
        $this->assertStringNotContainsString(self::NEW_PORTAL, $html);
    }

    public function test_password_login_still_links_to_the_old_sso(): void
    {
        $html = $this->navHtml([]);

        $this->assertSame(2, substr_count($html, self::OLD_PORTAL));
    }
}
