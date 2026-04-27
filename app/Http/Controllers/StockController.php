<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use Illuminate\Http\Request;
use App\Traits\Paginatable;

class StockController extends Controller
{
    use Paginatable;

    public function index(Request $request)
    {
        $query = Stock::with('plantSize.plant.category', 'headquarter');

        // ── Filtros de búsqueda ──────────────────────────────────────────
        $query->when(
            $request->search,
            fn($q) =>
            $q->whereHas(
                'plantSize.plant',
                fn($p) =>
                $p->where('name', 'like', "%{$request->search}%")
            )
        );
        $query->when(
            $request->headquarter_id,
            fn($q) =>
            $q->where('headquarter_id', $request->headquarter_id)
        );
        $query->when(
            $request->status,
            fn($q) =>
            $q->where('status', $request->status)
        );
        $query->when(
            $request->category_id,
            fn($q) =>
            $q->whereHas(
                'plantSize.plant',
                fn($p) =>
                $p->where('category_id', $request->category_id)
            )
        );
        $query->when(
            $request->date_from,
            fn($q) =>
            $q->whereDate('created_at', '>=', $request->date_from)
        );
        $query->when(
            $request->date_to,
            fn($q) =>
            $q->whereDate('created_at', '<=', $request->date_to)
        );

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    public function show(Request $request, $id)
    {
        // Todos pueden ver cualquier registro de stock
        return response()->json(
            Stock::with('plantSize.plant', 'headquarter')->findOrFail($id)
        );
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        $rules = [
            'plant_size_id'  => 'required|exists:plant_sizes,id',
            'headquarter_id' => 'sometimes|exists:headquarters,id',
            'quantity'       => 'required|integer|min:0',
            'description'    => 'nullable|string',
            'status'         => 'nullable|in:pending_arrival,exit_slope,pending_registration,available,in_transportation,not_available',
        ];

        if ($auth->isSuperAdmin() || $auth->isAdmin()) {
            $maxQuantity = $request->input('quantity', 0);
            $rules['recovery_quantity'] = "sometimes|integer|min:0|max:{$maxQuantity}";
        }

        $validated = $request->validate($rules);

        // No super_admin → solo puede crear/editar stock de su propia sede
        if (!$auth->isSuperAdmin()) {
            $validated['headquarter_id'] = $auth->headquarter_id;
        }

        if (empty($validated['headquarter_id'])) {
            return response()->json(['message' => 'Se requiere headquarter_id'], 422);
        }

        $dataToUpdate = [
            'quantity'    => $validated['quantity'],
            'description' => $validated['description'] ?? null,
            'status'      => $validated['status'] ?? 'pending_arrival',
        ];

        if (isset($validated['recovery_quantity'])) {
            $dataToUpdate['recovery_quantity'] = $validated['recovery_quantity'];
        }

        $stock = Stock::updateOrCreate(
            [
                'plant_size_id'  => $validated['plant_size_id'],
                'headquarter_id' => $validated['headquarter_id'],
            ],
            $dataToUpdate
        );

        return response()->json($stock->load('plantSize.plant', 'headquarter'), 201);
    }

    public function update(Request $request, $id)
    {
        $auth  = auth()->user();
        $stock = Stock::findOrFail($id);

        // Solo puede editar stock de su propia sede
        if (!$auth->isSuperAdmin() && $stock->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado — solo puedes editar el stock de tu sede'], 403);
        }

        $rules = [
            'quantity'    => 'sometimes|integer|min:0',
            'description' => 'sometimes|nullable|string',
            'status'      => 'sometimes|in:pending_arrival,exit_slope,pending_registration,available,in_transportation,not_available',
        ];

        if ($auth->isSuperAdmin() || $auth->isAdmin()) {
            $maxQuantity = $request->input('quantity', $stock->quantity);
            $rules['recovery_quantity'] = "sometimes|integer|min:0|max:{$maxQuantity}";
        } elseif ($request->has('recovery_quantity')) {
            return response()->json(['message' => 'No autorizado — solo administradores pueden modificar el stock en recuperación'], 403);
        }

        $validated = $request->validate($rules);

        $stock->update($validated);
        return response()->json($stock->load('plantSize.plant', 'headquarter'));
    }

    public function destroy(Request $request, $id)
    {
        $auth  = auth()->user();
        $stock = Stock::findOrFail($id);

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        if ($auth->isAdmin() && $stock->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado — solo puedes eliminar stock de tu sede'], 403);
        }

        $stock->delete();
        return response()->noContent();
    }

    // Todos pueden ver stock de cualquier sede
    public function indexByHeadquarter(Request $request, $headquarterId)
    {
        $query = Stock::with('plantSize.plant')
            ->where('headquarter_id', $headquarterId);

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    // Todos pueden ver stock de cualquier planta en cualquier sede
    public function indexByPlant(Request $request, $plantId)
    {
        $query = Stock::with('plantSize', 'headquarter')
            ->whereHas('plantSize', fn($q) => $q->where('plant_id', $plantId));

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }
}
