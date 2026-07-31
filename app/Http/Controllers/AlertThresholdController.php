<?php

namespace App\Http\Controllers;

use App\Models\AlertThreshold;
use Illuminate\Http\Request;

class AlertThresholdController extends Controller
{
    public function index(Request $request)
    {
        $query = AlertThreshold::with('category', 'plantSize.plant', 'headquarter');

        $query->when(
            $request->headquarter_id,
            fn($q) => $q->where('headquarter_id', $request->headquarter_id)
        );

        return response()->json($query->get());
    }

    public function show($id)
    {
        return response()->json(
            AlertThreshold::with('category', 'plantSize.plant', 'headquarter')->findOrFail($id)
        );
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'type'           => 'required|in:global,category,plant_size',
            'category_id'    => 'nullable|exists:categories,id',
            'plant_size_id'  => 'nullable|exists:plant_sizes,id',
            'headquarter_id' => 'nullable|exists:headquarters,id',
            'min_quantity'   => 'required|integer|min:1',
            'active'         => 'sometimes|boolean',
            'description'    => 'nullable|string',
        ]);

        // Admin solo puede crear umbrales para su sede
        if ($auth->isAdmin()) {
            $validated['headquarter_id'] = $auth->headquarter_id;
        }

        // Validar que los campos opcionales correspondan al tipo
        if ($validated['type'] === 'category' && empty($validated['category_id'])) {
            return response()->json(['message' => 'category_id es requerido para tipo category'], 422);
        }
        if ($validated['type'] === 'plant_size' && empty($validated['plant_size_id'])) {
            return response()->json(['message' => 'plant_size_id es requerido para tipo plant_size'], 422);
        }

        $threshold = AlertThreshold::create($validated);

        return response()->json(
            $threshold->load('category', 'plantSize.plant', 'headquarter'),
            201
        );
    }

    public function update(Request $request, $id)
    {
        $auth      = auth()->user();
        $threshold = AlertThreshold::findOrFail($id);

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        if ($auth->isAdmin() && $threshold->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'min_quantity' => 'sometimes|integer|min:1',
            'active'       => 'sometimes|boolean',
            'description'  => 'sometimes|nullable|string',
        ]);

        $threshold->update($validated);

        return response()->json(
            $threshold->load('category', 'plantSize.plant', 'headquarter')
        );
    }

    public function destroy($id)
    {
        $auth      = auth()->user();
        $threshold = AlertThreshold::findOrFail($id);

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $threshold->delete();
        return response()->noContent();
    }
}