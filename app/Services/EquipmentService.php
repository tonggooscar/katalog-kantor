<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class EquipmentService
{
    /**
     * Retrieve all equipment records, optionally filtered by search, category, or status.
     */
    public function getAll(?string $search = null, ?int $categoryId = null, ?string $status = null): Collection
    {
        return $this->buildFilteredQuery($search, $categoryId, $status)->get();
    }

    public function create(array $data): Equipment
    {
        try {
            return Equipment::create($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'code' => 'kode peralatan sudah dipakai.',
            ]);
        }
    }

    public function update(Equipment $equipment, array $data): Equipment
    {
        try {
            $equipment->update($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'code' => 'kode peralatan sudah dipakai.',
            ]);
        }

        return $equipment->fresh('category');
    }

    public function delete(Equipment $equipment): void
    {
        $equipment->delete(); // Otomatis Soft Delete jika model memakai trait SoftDeletes
    }

    protected function buildFilteredQuery(?string $search, ?int $categoryId, ?string $status): Builder
    {
        return Equipment::with('category')
            ->when($search !== null && $search !== '', function (Builder $query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function (Builder $subQuery) use ($term) {
                    $subQuery->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term);
                });
            })
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($status !== null && $status !== '', fn (Builder $query) => $query->where('status', $status))
            ->latest();
    }
}
