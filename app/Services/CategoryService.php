<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    /**
     * Retrieve all categories with total equipment counts for dashboard/catalog views.
     */
    public function getAllWithEquipmentCount(): Collection
    {
        return Category::withCount('equipments')
            // Jumlah termasuk data soft-deleted, dipakai UI untuk menentukan
            // apakah kategori benar-benar bisa dihapus (sama dengan aturan delete()).
            ->withCount(['equipments as all_equipments_count' => fn ($query) => $query->withTrashed()])
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Category
    {
        try {
            return Category::create($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'nama kategori sudah dipakai.',
            ]);
        }
    }

    public function update(Category $category, array $data): Category
    {
        try {
            $category->update($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'nama kategori sudah dipakai.',
            ]);
        }

        return $category;
    }

    /**
     * Delete a category only when no equipment is assigned to it.
     *
     * Data peralatan yang sudah di-soft-delete tetap dihitung agar cascade
     * foreign key tidak menghapusnya permanen.
     */
    public function delete(Category $category): bool
    {
        if ($category->equipments()->withTrashed()->exists()) {
            return false;
        }

        $category->delete();

        return true;
    }
}
