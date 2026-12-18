<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EquipmentService
{
    /**
     * Retrieve all equipment records, optionally filtered by search, category, or status.
     */
    public function getAll(?string $search = null, ?int $categoryId = null, ?string $status = null): Collection
    {
        return $this->buildFilteredQuery($search, $categoryId, $status)->get();
    }

    /**
     * Retrieve paginated equipment records for Web catalog views.
     */
    public function paginate(
        ?string $search = null,
        ?int $categoryId = null,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->buildFilteredQuery($search, $categoryId, $status)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Compute summary statistics for equipment statuses and categories.
     *
     * @return array{total: int, aktif: int, nonaktif: int, categories: int}
     */
    public function getSummaryStats(): array
    {
        $countsByStatus = Equipment::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $aktif = (int) ($countsByStatus['aktif'] ?? 0);
        $nonaktif = (int) ($countsByStatus['nonaktif'] ?? 0);

        return [
            'total' => $aktif + $nonaktif,
            'aktif' => $aktif,
            'nonaktif' => $nonaktif,
            'categories' => Category::count(),
        ];
    }

    public function create(array $data): Equipment
    {
        return Equipment::create($data);
    }

    public function update(Equipment $equipment, array $data): Equipment
    {
        $equipment->update($data);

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
