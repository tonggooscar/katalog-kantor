<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_categories_via_web(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin);

        $this->post('/categories', ['name' => 'Furnitur Kantor'])
            ->assertRedirect('/categories');

        $category = Category::where('name', 'Furnitur Kantor')->firstOrFail();

        $this->put("/categories/{$category->id}", ['name' => 'Furnitur'])
            ->assertRedirect('/categories');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Furnitur',
        ]);

        $this->delete("/categories/{$category->id}")
            ->assertRedirect('/categories');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name' => 'Elektronik']);

        $this->actingAs($admin)
            ->post('/categories', ['name' => 'Elektronik'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Category::count());
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-001',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_viewer_cannot_manage_categories(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = Category::create(['name' => 'Elektronik']);

        $this->actingAs($viewer);

        $this->get('/categories/create')->assertStatus(403);
        $this->post('/categories', ['name' => 'Baru'])->assertStatus(403);
        $this->get("/categories/{$category->id}/edit")->assertStatus(403);
        $this->put("/categories/{$category->id}", ['name' => 'Ubah'])->assertStatus(403);
        $this->delete("/categories/{$category->id}")->assertStatus(403);
    }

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

        $this->actingAs($admin)
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertSoftDeleted('equipment', ['id' => $equipment->id]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(409);

        $this->assertSoftDeleted('equipment', ['id' => $equipment->id]);
    }
}
