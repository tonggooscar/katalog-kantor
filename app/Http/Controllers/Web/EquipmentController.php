<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(): View
    {
        return view('equipments.index');
    }

    public function create(): View
    {
        return view('equipments.create');
    }

    public function show(string $equipment): View
    {
        return view('equipments.show', ['equipmentId' => $equipment]);
    }

    public function edit(string $equipment): View
    {
        return view('equipments.edit', ['equipmentId' => $equipment]);
    }
}
