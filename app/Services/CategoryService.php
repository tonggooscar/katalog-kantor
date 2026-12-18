<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    /**
     * Retrieve all categories ordered alphabetically.
     */
    public function getAll(): Collection
    {
        return Category::orderBy('name')->get();
    }

    /**
     * Retrieve all categories with total equipment counts for dashboard/catalog views.
     */
    public function getAllWithEquipmentCount(): Collection
    {
        return Category::withCount('equipments')
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    /**
     * Delete a category only when no equipment is assigned to it.
     */
    public function delete(Category $category): bool
    {
        if ($category->equipments()->exists()) {
            return false;
        }

        $category->delete();

        return true;
    }
}
