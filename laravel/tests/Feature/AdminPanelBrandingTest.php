<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPanelBrandingTest extends TestCase
{
    public function test_admin_login_uses_panen_langsung_branding(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('PanenLangsung')
            ->assertDontSee('Laravel');
    }
}
