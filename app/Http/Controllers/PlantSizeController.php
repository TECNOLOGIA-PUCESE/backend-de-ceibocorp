<?php

namespace App\Http\Controllers;

use App\Models\PlantSize;
use Illuminate\Http\Request;

class PlantSizeController extends Controller
{
    public function index()
    {
        return response()->json(PlantSize::with('plant')->get());
    }

    public function show($id)
    {
        return response()->json(PlantSize::with('plant', 'stocks')->findOrFail($id));
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'plant_id'        => 'required|exists:plants,id',
            'size_name'       => 'required|string|max:50',
            'unit_price'      => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
        ]);

        $plantSize = PlantSize::create($validated);

        return response()->json($plantSize->load('plant'), 201);
    }

    public function update(Request $request, $id)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $plantSize = PlantSize::findOrFail($id);

        $validated = $request->validate([
            'size_name'       => 'sometimes|string|max:50',
            'unit_price'      => 'sometimes|numeric|min:0',
            'wholesale_price' => 'sometimes|numeric|min:0',
        ]);

        $plantSize->update($validated);

        return response()->json($plantSize->load('plant'));
    }

    public function destroy(Request $request, $id)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $plantSize = PlantSize::findOrFail($id);
        $plantSize->delete();

        return response()->noContent();
    }

    public function indexByPlant(Request $request, $plantId)
    {
        $auth  = auth()->user();
        $sizes = PlantSize::with([
            'stocks' => function ($q) use ($auth) {
                if (!$auth->isSuperAdmin()) {
                    $q->where('headquarter_id', $auth->headquarter_id);
                }
            }
        ])
            ->where('plant_id', $plantId)
            ->get();

        return response()->json($sizes);
    }
}