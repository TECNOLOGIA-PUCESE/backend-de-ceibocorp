<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;


class CategoryController extends Controller
{
    // Todos pueden ver categorías
    public function index()
    {
        return response()->json(Category::all());
    }

    public function show($id)
    {
        return response()->json(Category::findOrFail($id));
    }

    // bodeguero NO puede crear categorías
    public function store(Request $request)
    {
        $auth = auth()->user();


        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'name'        => 'required|string|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($validated);

        return response()->json($category, 201);
    }

    public function update(Request $request, $id)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'sometimes|string|unique:categories,name,' . $id,
            'description' => 'sometimes|nullable|string',
        ]);

        $category->update($validated);

        return response()->json($category);
    }

    // bodeguero NO puede eliminar categorías
    public function destroy(Request $request, $id)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $category = Category::findOrFail($id);
        $category->delete();

        return response()->noContent();
    }
}
