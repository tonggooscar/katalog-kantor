<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EquipmentWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_protected_web_routes(): void
    {
        $this->get('/equipments')->assertRedirect('/login');
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_user_can_login_and_logout_via_web(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@kantor.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => 'admin@kantor.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => 'admin@kantor.com',
            'password' => 'password',
        ])->assertRedirect('/equipments');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_viewer_can_read_catalog_and_categories_but_gets_403_on_write_routes(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = Category::create(['name' => 'Elektronik & Komputer']);
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-100',
            'name' => 'Monitor 24 Inch',
            'status' => 'aktif',
        ]);

        $this->actingAs($viewer);

        $this->get('/equipments')
            ->assertStatus(200)
            ->assertSee('data-equipment-index', false)
            ->assertSee('data-is-admin="0"', false)
            ->assertDontSee('+ Tambah Peralatan');

        $this->getJson('/api/equipments')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Monitor 24 Inch']);

        $this->get('/categories')
            ->assertStatus(200)
            ->assertSee('Elektronik &amp; Komputer', false);

        $this->get("/equipments/{$equipment->id}")
            ->assertStatus(200)
            ->assertSee('EQ-100');

        $this->get('/equipments/create')->assertStatus(403);
        $this->post('/equipments', [
            'category_id' => $category->id,
            'code' => 'EQ-101',
            'name' => 'Keyboard',
            'status' => 'aktif',
        ])->assertStatus(403);
        $this->get("/equipments/{$equipment->id}/edit")->assertStatus(403);
        $this->put("/equipments/{$equipment->id}", [
            'category_id' => $category->id,
            'code' => 'EQ-100',
            'name' => 'Monitor Updated',
            'status' => 'aktif',
        ])->assertStatus(403);
        $this->delete("/equipments/{$equipment->id}")->assertStatus(403);
    }

    public function test_admin_can_crud_and_filter_equipments_via_web(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $catA = Category::create(['name' => 'Elektronik']);
        $catB = Category::create(['name' => 'Furnitur']);

        $this->actingAs($admin);

        // Create
        $this->post('/equipments', [
            'category_id' => $catA->id,
            'code' => 'EQ-201',
            'name' => 'Laptop Kerja',
            'status' => 'aktif',
        ])->assertRedirect();

        $equipment = Equipment::where('code', 'EQ-201')->firstOrFail();

        // Filter (dilayani endpoint API yang dipakai halaman daftar)
        $this->getJson('/api/equipments?search=Laptop&category_id='.$catA->id.'&status=aktif')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Laptop Kerja']);

        // Update with same code
        $this->put("/equipments/{$equipment->id}", [
            'category_id' => $catB->id,
            'code' => 'EQ-201',
            'name' => 'Meja Rapat',
            'status' => 'nonaktif',
        ])->assertRedirect("/equipments/{$equipment->id}");

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'category_id' => $catB->id,
            'code' => 'EQ-201',
            'name' => 'Meja Rapat',
            'status' => 'nonaktif',
        ]);

        // Soft delete
        $this->delete("/equipments/{$equipment->id}")
            ->assertRedirect('/equipments');

        $this->assertSoftDeleted('equipment', ['id' => $equipment->id]);
    }

    public function test_soft_deleted_code_can_be_reused_via_web_form(): void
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

        $this->actingAs($admin);

        $this->post('/equipments', [
            'category_id' => $category->id,
            'code' => 'BRG-003',
            'name' => 'Laptop Baru',
            'status' => 'aktif',
        ])->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSoftDeleted('equipment', ['id' => $oldEquipment->id]);
        $this->assertSame(2, Equipment::withTrashed()->where('code', 'BRG-003')->count());
        $this->assertSame(1, Equipment::where('code', 'BRG-003')->count());
    }

    public function test_duplicate_code_is_rejected_via_web_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Elektronik']);

        Equipment::create([
            'category_id' => $category->id,
            'code' => 'EQ-DUP',
            'name' => 'Laptop',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin);

        $this->post('/equipments', [
            'category_id' => $category->id,
            'code' => 'EQ-DUP',
            'name' => 'Laptop Kedua',
            'status' => 'aktif',
        ])->assertSessionHasErrors('code');

        $this->assertSame(1, Equipment::where('code', 'EQ-DUP')->count());
    }
}
