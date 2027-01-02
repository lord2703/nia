<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// partials/sidebar, used by both portals.
class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_portal_lists_its_pages_and_keeps_logout_below_the_list(): void
    {
        $pages = [
            'admin' => ['Dashboard', 'Farmers', 'Contributions', 'Reports', 'Audit Trail', 'Users', 'Settings', 'Profile'],
            'collector' => ['Dashboard', 'Record Payment', 'Contributions', 'Overdue', 'Receipts', 'Farmers', 'Profile'],
        ];
        foreach ($pages as $role => $labels) {
            $this->actingAsStaff($role);
            $html = $this->get("/{$role}/profile")->assertOk()->getContent();

            preg_match('/<nav class="sidebar-nav".*?<\/nav>/s', $html, $nav);
            preg_match_all('/<\/i><span>(.*?)<\/span>/', $nav[0], $found);
            $this->assertSame($labels, $found[1]);
            $this->assertStringNotContainsString('data-logout', $nav[0]);
            $this->assertMatchesRegularExpression('/<\/nav>.*sidebar-footer.*data-logout.*<\/aside>/s', $html);
            $this->assertMatchesRegularExpression('/class="nav-item active">\s*<i[^>]*><\/i><span>Profile/', $nav[0]);
        }
    }
}
