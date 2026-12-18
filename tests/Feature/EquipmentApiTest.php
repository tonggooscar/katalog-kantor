<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_gets_401(): void
    {
        $this->getJson('/api/equipments')
             ->assertStatus(401);
    }

    public function test_admin_can_create_and_update_equipment_with_same_code(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $category = Category::create(['name' => 'Elektronik']);

        Sanctum::actingAs($admin);

        // 1. Tambah peralatan baru
        $response = $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code'        => 'EQ-001',
            'name'        => 'Laptop Kantor',
            'status'      => 'aktif',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.code', 'EQ-001');

        $equipmentId = $response->json('data.id');

        $this->putJson("/api/equipments/{$equipmentId}", [
            'category_id' => $category->id,
            'code'        => 'EQ-001',
            'name'        => 'Laptop Kantor Pro',
            'status'      => 'aktif',
        ])->assertStatus(200)
          ->assertJsonPath('data.name', 'Laptop Kantor Pro');
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code'        => 'EQ-001',
            'name'        => 'Printer',
            'status'      => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code'        => 'EQ-001',
            'name'        => 'Scanner',
            'status'      => 'aktif',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['code']);
    }

    public function test_viewer_cannot_create_update_or_delete_equipment(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = Category::create(['name' => 'Elektronik']);
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code'        => 'EQ-002',
            'name'        => 'Proyektor',
            'status'      => 'aktif',
        ]);

        Sanctum::actingAs($viewer);

        $this->getJson('/api/equipments')->assertStatus(200);

        $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code'        => 'EQ-003',
            'name'        => 'Meja Kerja',
            'status'      => 'aktif',
        ])->assertStatus(403);

        $this->putJson("/api/equipments/{$equipment->id}", [
            'name' => 'Proyektor HD',
        ])->assertStatus(403);

        $this->deleteJson("/api/equipments/{$equipment->id}")
             ->assertStatus(403);
    }
}
