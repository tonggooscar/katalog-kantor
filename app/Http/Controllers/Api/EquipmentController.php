<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use App\Services\EquipmentService;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function __construct(protected EquipmentService $equipmentService) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [], [
            'category_id' => 'kategori',
            'status' => 'status',
            'per_page' => 'jumlah per halaman',
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : null;
        $search = $search === '' ? null : $search;
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;
        $status = $validated['status'] ?? null;
        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : 15;

        $equipments = $this->equipmentService->paginate($search, $categoryId, $status, $perPage);
        $summary = $this->equipmentService->statusSummary($search, $categoryId, $status);

        return response()->json([
            'data' => $equipments->items(),
            'meta' => [
                'current_page' => $equipments->currentPage(),
                'last_page' => $equipments->lastPage(),
                'per_page' => $equipments->perPage(),
                'total' => $equipments->total(),
                'from' => $equipments->firstItem(),
                'to' => $equipments->lastItem(),
                'active' => $summary['aktif'],
                'inactive' => $summary['nonaktif'],
            ],
            'links' => [
                'prev' => $equipments->previousPageUrl(),
                'next' => $equipments->nextPageUrl(),
            ],
        ]);
    }

    public function store(StoreEquipmentRequest $request)
    {
        $equipment = $this->equipmentService->create($request->validated());

        return response()->json([
            'message' => 'Peralatan berhasil ditambahkan.',
            'data' => $equipment->load('category'),
        ], 201);
    }

    public function show(Equipment $equipment)
    {
        return response()->json([
            'data' => $equipment->load('category'),
        ]);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment)
    {
        $updated = $this->equipmentService->update($equipment, $request->validated());

        return response()->json([
            'message' => 'Peralatan berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Equipment $equipment)
    {
        $this->equipmentService->delete($equipment);

        return response()->json([
            'message' => 'Peralatan berhasil dihapus.',
        ]);
    }
}
