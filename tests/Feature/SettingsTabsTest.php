<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The Settings page is split into tabs; every section is still on the page and ?tab= says which one opens.
class SettingsTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_section_is_on_the_page_and_the_first_tab_opens_by_default(): void
    {
        $this->actingAsStaff('admin');

        $page = $this->get('/admin/settings')->assertOk();
        foreach (['Organisation Details', 'Contribution Settings', 'GCash Payment QR Code', 'Irrigation Areas', 'Security', 'Notifications', 'Appearance', 'Database Backups'] as $section) {
            $page->assertSee('<h3 class="card-title">' . $section, false);
        }
        $page->assertSee('settings-tab active" id="settingsTab-organisation"', false)
            ->assertSee('id="settingsPane-organisation" role="tabpanel" aria-labelledby="settingsTab-organisation" tabindex="0" >', false)
            ->assertSee('id="settingsPane-backups" role="tabpanel" aria-labelledby="settingsTab-backups" tabindex="0"  hidden', false);
    }

    public function test_the_tab_comes_from_the_address_and_nonsense_is_ignored(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin/settings?tab=security')->assertOk()
            ->assertSee('settings-tab active" id="settingsTab-security"', false);

        $this->get('/admin/settings?tab=nope')->assertOk()->assertSee('settings-tab active" id="settingsTab-organisation"', false);
        $this->get('/admin/settings?tab[]=security')->assertStatus(400);
    }

    public function test_save_changes_only_shows_on_the_tabs_it_saves(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin/settings?tab=notifications')->assertOk()->assertDontSee('btn-save-settings is-unused', false);
        $this->get('/admin/settings?tab=backups')->assertOk()->assertSee('btn-save-settings is-unused', false);
    }
}
