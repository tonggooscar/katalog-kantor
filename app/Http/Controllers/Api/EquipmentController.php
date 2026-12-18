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
        ], [], [
            'category_id' => 'kategori',
            'status' => 'status',
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : null;
        $search = $search === '' ? null : $search;
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;
        $status = $validated['status'] ?? null;

        return response()->json([
            'data' => $this->equipmentService->getAll($search, $categoryId, $status),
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
