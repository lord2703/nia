<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The topbar both portals share (partials/topbar.blade.php).
class TopbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_portals_have_the_theme_button_and_no_search(): void
    {
        foreach (['admin', 'collector'] as $role) {
            $this->actingAsStaff($role);

            $this->get("/{$role}/dashboard")->assertOk()
                ->assertSee('id="themeToggle"', false)
                ->assertSee('id="notifBell"', false)
                ->assertSee('css/shared/shell.css', false)
                ->assertDontSee('topbarSearch', false);
            $this->get("/{$role}/ajax/search?q=Juan")->assertNotFound();
        }
    }
}
