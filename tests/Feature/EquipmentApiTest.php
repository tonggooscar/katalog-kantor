<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Services\EquipmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_gets_401(): void
    {
        $this->getJson('/api/equipments')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Sesi tidak valid atau sudah berakhir. Silakan login.');
    }

    public function test_missing_resource_returns_indonesian_404_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments?status=rusak')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->getJson('/api/equipments?category_id=abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);

        $this->getJson('/api/equipments?category_id=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_api_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'tidak-ada@kantor.com',
                'password' => 'salah',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => 'tidak-ada@kantor.com',
            'password' => 'salah',
        ])->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.');
    }

    public function test_service_maps_unique_code_violation_to_validation_error(): void
    {
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-RACE',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        try {
            app(EquipmentService::class)->create([
                'category_id' => $category->id,
                'code' => 'EQ-RACE',
                'name' => 'Scanner',
                'status' => 'aktif',
            ]);
            $this->fail('ValidationException tidak dilempar untuk kode duplikat.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('code', $exception->errors());
        }
    }

    public function test_api_token_expires_after_configured_lifetime(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->travel(8)->days();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/equipments')
            ->assertStatus(401);

        $this->travelBack();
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

    public function test_index_is_paginated_with_summary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        for ($i = 1; $i <= 20; $i++) {
            Equipment::create([
                'category_id' => $category->id,
                'code' => sprintf('EQ-PAGE-%02d', $i),
                'name' => 'Peralatan '.$i,
                'status' => $i <= 12 ? 'aktif' : 'nonaktif',
            ]);
        }

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments?per_page=15')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.active', 12)
            ->assertJsonPath('meta.inactive', 8)
            ->assertJsonCount(15, 'data');

        $this->getJson('/api/equipments?per_page=15&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data');
    }

    public function test_index_rejects_invalid_pagination_params(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments?per_page=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/equipments?per_page=101')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/equipments?per_page=abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/equipments?page=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['page']);
    }

    public function test_pagination_respects_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        for ($i = 1; $i <= 10; $i++) {
            Equipment::create([
                'category_id' => $category->id,
                'code' => sprintf('EQ-FILTER-%02d', $i),
                'name' => 'Peralatan '.$i,
                'status' => $i <= 5 ? 'aktif' : 'nonaktif',
            ]);
        }

        Sanctum::actingAs($admin);

        $this->getJson('/api/equipments?status=aktif&per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.active', 5)
            ->assertJsonPath('meta.inactive', 0)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/equipments?status=aktif&per_page=2&page=3')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_session_authenticated_user_can_logout_via_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout berhasil');
    }

    public function test_user_can_login_via_api(): void
    {
        User::factory()->create([
            'email' => 'login@kantor.com',
            'password' => Hash::make('password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@kantor.com',
            'password' => 'password',
        ])->assertStatus(200)
            ->assertJsonPath('user.email', 'login@kantor.com')
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role'],
            ]);
    }

    public function test_invalid_credentials_are_rejected_by_api_login(): void
    {
        User::factory()->create([
            'email' => 'login@kantor.com',
            'password' => Hash::make('password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@kantor.com',
            'password' => 'salah',
        ])->assertStatus(401);
    }
}
