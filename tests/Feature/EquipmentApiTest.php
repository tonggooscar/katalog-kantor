<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\QueryException;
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
            'code' => 'EQ-001',
            'name' => 'Laptop Kantor',
            'status' => 'aktif',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.code', 'EQ-001');

        $equipmentId = $response->json('data.id');

        $this->putJson("/api/equipments/{$equipmentId}", [
            'category_id' => $category->id,
            'code' => 'EQ-001',
            'name' => 'Laptop Kantor Pro',
            'status' => 'aktif',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Laptop Kantor Pro');
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-001',
            'name' => 'Printer',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code' => 'EQ-001',
            'name' => 'Scanner',
            'status' => 'aktif',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_viewer_cannot_create_update_or_delete_equipment(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = Category::create(['name' => 'Elektronik']);
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-002',
            'name' => 'Proyektor',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($viewer);

        $this->getJson('/api/equipments')->assertStatus(200);

        $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code' => 'EQ-003',
            'name' => 'Meja Kerja',
            'status' => 'aktif',
        ])->assertStatus(403);

        $this->putJson("/api/equipments/{$equipment->id}", [
            'name' => 'Proyektor HD',
        ])->assertStatus(403);

        $this->deleteJson("/api/equipments/{$equipment->id}")
            ->assertStatus(403);
    }

    public function test_code_of_soft_deleted_equipment_can_be_reused(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        $oldEquipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'BRG-003',
            'name' => 'Laptop Lama',
            'status' => 'nonaktif',
        ]);
        $oldEquipment->delete();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/equipments', [
            'category_id' => $category->id,
            'code' => 'BRG-003',
            'name' => 'Laptop Baru',
            'status' => 'aktif',
        ])->assertStatus(201)
            ->assertJsonPath('data.code', 'BRG-003');

        $this->assertSoftDeleted('equipment', ['id' => $oldEquipment->id]);
        $this->assertSame(2, Equipment::withTrashed()->where('code', 'BRG-003')->count());
        $this->assertSame(1, Equipment::where('code', 'BRG-003')->count());
        $this->assertDatabaseHas('equipment', [
            'id' => $response->json('data.id'),
            'code' => 'BRG-003',
            'deleted_at' => null,
        ]);
    }

    public function test_code_of_soft_deleted_equipment_can_be_used_when_updating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        $deletedEquipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'BRG-003',
            'name' => 'Laptop Lama',
            'status' => 'nonaktif',
        ]);
        $deletedEquipment->delete();

        $activeEquipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'BRG-010',
            'name' => 'Monitor',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->putJson("/api/equipments/{$activeEquipment->id}", [
            'code' => 'BRG-003',
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'BRG-003');

        $this->assertSoftDeleted('equipment', ['id' => $deletedEquipment->id]);
        $this->assertDatabaseHas('equipment', [
            'id' => $activeEquipment->id,
            'code' => 'BRG-003',
        ]);
    }

    public function test_database_rejects_duplicate_code_between_active_equipment(): void
    {
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'BRG-100',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        $this->expectException(QueryException::class);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'BRG-100',
            'name' => 'Laptop Kedua',
            'status' => 'aktif',
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/equipments', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id', 'code', 'name', 'status']);
    }

    public function test_update_to_code_owned_by_another_equipment_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-A',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        $target = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-B',
            'name' => 'Monitor',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->putJson("/api/equipments/{$target->id}", [
            'code' => 'EQ-A',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->assertDatabaseHas('equipment', [
            'id' => $target->id,
            'code' => 'EQ-B',
        ]);
    }

    public function test_index_returns_equipment_with_category_relation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-STRUKTUR',
            'name' => 'Proyektor',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'code', 'name', 'category_id', 'status', 'category' => ['id', 'name']],
                ],
            ]);
    }

    public function test_session_authenticated_user_can_logout_via_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout berhasil');
    }
}
