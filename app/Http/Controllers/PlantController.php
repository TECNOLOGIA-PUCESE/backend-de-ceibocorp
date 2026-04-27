<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use Illuminate\Http\Request;
use App\Traits\Paginatable;

class PlantController extends Controller
{
    use Paginatable;

    public function index(Request $request)
    {
        $auth  = auth()->user();
        $query = Plant::with('category', 'plantSizes', 'headquarter');

        // ── Filtros de búsqueda (aplican a todos los roles) ──────────────
        $query->when($request->search, fn($q) =>
            $q->where('name', 'like', "%{$request->search}%")
        );
        $query->when($request->category_id, fn($q) =>
            $q->where('category_id', $request->category_id)
        );
        $query->when($request->headquarter_id, fn($q) =>
            $q->where('headquarter_id', $request->headquarter_id)
        );
    
        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    public function show($id)
    {
        // Todos pueden ver cualquier planta
        return response()->json(
            Plant::with('category', 'plantSizes', 'headquarter')->findOrFail($id)
        );
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
        ]);

        $validated['headquarter_id'] = $auth->isSuperAdmin()
            ? $request->input('headquarter_id')
            : $auth->headquarter_id;

        if (!$validated['headquarter_id']) {
            return response()->json(['message' => 'Se requiere headquarter_id'], 422);
        }

        return response()->json(
            Plant::create($validated)->load('category', 'headquarter'),
            201
        );
    }

    public function update(Request $request, $id)
    {
        $auth  = auth()->user();
        $plant = Plant::findOrFail($id);

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // Admin solo puede editar plantas de SU sede
        if ($auth->isAdmin() && $plant->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado — solo puedes editar plantas de tu sede'], 403);
        }

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'sometimes|nullable|string',
            'category_id' => 'sometimes|exists:categories,id',
        ]);

        $plant->update($validated);

        return response()->json($plant->load('category', 'headquarter'));
    }

    public function destroy(Request $request, $id)
    {
        $auth  = auth()->user();
        $plant = Plant::findOrFail($id);

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        if ($auth->isAdmin() && $plant->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado — solo puedes eliminar plantas de tu sede'], 403);
        }

        $plant->delete();
        return response()->noContent();
    }
}