<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class EquipmentService
{
    /**
     * Retrieve paginated equipment records, optionally filtered.
     */
    public function paginate(
        ?string $search = null,
        ?int $categoryId = null,
        ?string $status = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return $this->buildFilteredQuery($search, $categoryId, $status)
            ->with('category')
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Count filtered equipment per status for the summary strip.
     *
     * @return array{aktif: int, nonaktif: int}
     */
    public function statusSummary(?string $search = null, ?int $categoryId = null, ?string $status = null): array
    {
        $counts = $this->buildFilteredQuery($search, $categoryId, $status)
            ->reorder()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'aktif' => (int) ($counts['aktif'] ?? 0),
            'nonaktif' => (int) ($counts['nonaktif'] ?? 0),
        ];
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
        return Equipment::query()
            ->when($search !== null && $search !== '', function (Builder $query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function (Builder $subQuery) use ($term) {
                    $subQuery->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term);
                });
            })
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($status !== null && $status !== '', fn (Builder $query) => $query->where('status', $status));
    }
}
