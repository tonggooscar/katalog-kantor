<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_categories_via_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/categories', ['name' => 'Jaringan']);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Jaringan');

        $categoryId = $response->json('data.id');

        $this->putJson("/api/categories/{$categoryId}", ['name' => 'Jaringan & Komunikasi'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Jaringan & Komunikasi');

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
    }

    public function test_api_rejects_deleting_category_with_equipment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-001',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(409);
    }

    public function test_category_name_must_be_unique_via_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name' => 'Elektronik']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/categories', ['name' => 'Elektronik'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->assertSame(1, Category::count());
    }

    public function test_viewer_cannot_manage_categories_via_api(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = Category::create(['name' => 'Elektronik']);

        Sanctum::actingAs($viewer);

        $this->getJson('/api/categories')->assertStatus(200);

        $this->postJson('/api/categories', ['name' => 'Baru'])->assertStatus(403);
        $this->putJson("/api/categories/{$category->id}", ['name' => 'Ubah'])->assertStatus(403);
        $this->deleteJson("/api/categories/{$category->id}")->assertStatus(403);
    }

    public function test_service_maps_unique_category_violation_to_validation_error(): void
    {
        Category::create(['name' => 'Elektronik']);

        try {
            app(CategoryService::class)->create(['name' => 'Elektronik']);
            $this->fail('ValidationException tidak dilempar untuk nama kategori duplikat.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }

    public function test_category_index_reports_trashed_equipment_count(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-TRASHED-COUNT',
            'name' => 'Laptop Lama',
            'status' => 'nonaktif',
        ]);
        $equipment->delete();

        Sanctum::actingAs($admin);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.equipments_count', 0)
            ->assertJsonPath('data.0.all_equipments_count', 1);
    }

    public function test_category_with_only_soft_deleted_equipment_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-TRASHED',
            'name' => 'Laptop Lama',
            'status' => 'nonaktif',
        ]);
        $equipment->delete();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertSoftDeleted('equipment', ['id' => $equipment->id]);
    }
}
