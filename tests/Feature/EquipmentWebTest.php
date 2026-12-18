<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_shell_renders_api_login_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-login-form', false)
            ->assertSee('js/api.js', false)
            ->assertSee('js/auth.js', false);
    }

    public function test_equipment_pages_are_shells_without_server_side_data(): void
    {
        $category = Category::create(['name' => 'Elektronik']);
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-SHELL',
            'name' => 'Monitor Rahasia',
            'status' => 'aktif',
        ]);

        $this->get('/equipments')
            ->assertOk()
            ->assertSee('data-equipment-index', false)
            ->assertSee('/api/equipments', false)
            ->assertDontSee('jquery.min.js', false)
            ->assertDontSee('Monitor Rahasia');

        $this->get('/equipments/create')
            ->assertOk()
            ->assertSee('data-equipment-form', false);

        $this->get("/equipments/{$equipment->id}")
            ->assertOk()
            ->assertSee('data-equipment-show', false)
            ->assertSee('data-retry', false)
            ->assertDontSee('Monitor Rahasia');

        $this->get("/equipments/{$equipment->id}/edit")
            ->assertOk()
            ->assertSee('data-equipment-id="'.$equipment->id.'"', false)
            ->assertSee('data-form-loading', false);
    }

    public function test_category_pages_are_shells_without_server_side_data(): void
    {
        $category = Category::create(['name' => 'Furnitur Rahasia']);

        $this->get('/categories')
            ->assertOk()
            ->assertSee('data-category-index', false)
            ->assertDontSee('Furnitur Rahasia');

        $this->get('/categories/create')
            ->assertOk()
            ->assertSee('data-category-form', false);

        $this->get("/categories/{$category->id}/edit")
            ->assertOk()
            ->assertSee('data-category-id="'.$category->id.'"', false)
            ->assertSee('data-form-loading', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }
}
