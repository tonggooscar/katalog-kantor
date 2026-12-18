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
            ->assertDontSee('Monitor Rahasia');

        $this->get('/equipments/create')
            ->assertOk()
            ->assertSee('data-equipment-form', false);

        $this->get("/equipments/{$equipment->id}")
            ->assertOk()
            ->assertSee('data-equipment-show', false)
            ->assertDontSee('Monitor Rahasia');

        $this->get("/equipments/{$equipment->id}/edit")
            ->assertOk()
            ->assertSee('data-equipment-id="'.$equipment->id.'"', false);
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
            ->assertSee('data-category-id="'.$category->id.'"', false);
    }
}
