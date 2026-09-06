<?php

namespace Tests\Feature;

use Tests\TestCase;

class InertiaFoundationTest extends TestCase
{
    public function test_preview_renders_inertia_dashboard_page(): void
    {
        $this->get('/preview')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Dashboard'));
    }
}
