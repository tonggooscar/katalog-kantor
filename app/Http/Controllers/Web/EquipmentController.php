<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use App\Services\CategoryService;
use App\Services\EquipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function __construct(
        protected EquipmentService $equipmentService,
        protected CategoryService $categoryService,
    ) {}

    public function index(): View
    {
        $categories = $this->categoryService->getAll();

        return view('equipments.index', [
            'categories' => $categories,
            'apiUrl' => url('/api/equipments'),
        ]);
    }

    public function create(): View
    {
        $categories = $this->categoryService->getAll();

        return view('equipments.create', compact('categories'));
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        $equipment = $this->equipmentService->create($request->validated());

        return redirect()
            ->route('equipments.show', $equipment)
            ->with('success', 'Peralatan berhasil ditambahkan.');
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load('category');

        return view('equipments.show', compact('equipment'));
    }

    public function edit(Equipment $equipment): View
    {
        $equipment->load('category');
        $categories = $this->categoryService->getAll();

        return view('equipments.edit', compact('equipment', 'categories'));
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $this->equipmentService->update($equipment, $request->validated());

        return redirect()
            ->route('equipments.show', $equipment)
            ->with('success', 'Peralatan berhasil diperbarui.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        $this->equipmentService->delete($equipment);

        return redirect()
            ->route('equipments.index')
            ->with('success', 'Peralatan berhasil dihapus.');
    }
}
