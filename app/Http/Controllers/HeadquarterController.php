<?php

namespace App\Http\Controllers;

use App\Models\Headquarter;
use Illuminate\Http\Request;

class HeadquarterController extends Controller
{
    private function formatHeadquarter(Headquarter $hq, $auth): array
    {
        $data = $hq->toArray();

        // Categorías únicas de las plantas que tienen stock en esta sede
        $data['categories'] = $hq->stocks()
            ->with('plantSize.plant.category')
            ->get()
            ->map(fn($s) => $s->plantSize?->plant?->category)
            ->filter()
            ->unique('id')
            ->values();

        // Empleados: solo super_admin y admin
        if (!$auth->isBodeguero()) {
            $data['employees'] = $hq->users()
                ->select('id', 'name', 'email', 'role_id')
                ->with('role:id,name')
                ->get();
        }

        return $data;
    }

    public function publicIndex()
    {
        return response()->json(
            Headquarter::select('id', 'name')->get()
        );
    }

    public function index(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isSuperAdmin()) {
            return response()->json(
                Headquarter::all()->map(fn($hq) => $this->formatHeadquarter($hq, $auth))
            );
        }

        $hq = Headquarter::findOrFail($auth->headquarter_id);
        return response()->json([$this->formatHeadquarter($hq, $auth)]);
    }

    public function show(Request $request, $id)
    {
        $auth        = auth()->user();
        $headquarter = Headquarter::findOrFail($id);

        if (!$auth->isSuperAdmin() && $auth->headquarter_id !== $headquarter->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        return response()->json($this->formatHeadquarter($headquarter, $auth));
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'name'    => 'required|string|max:100',
            'address' => 'nullable|string',
            'phone'   => 'nullable|string|max:20',
        ]);

        return response()->json(Headquarter::create($validated), 201);
    }

    public function update(Request $request, $id)
    {
        $auth = auth()->user();

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $headquarter = Headquarter::findOrFail($id);

        $validated = $request->validate([
            'name'    => 'sometimes|string|max:100',
            'address' => 'sometimes|nullable|string',
            'phone'   => 'sometimes|nullable|string|max:20',
        ]);

        $headquarter->update($validated);

        return response()->json($headquarter);
    }

    public function destroy(Request $request, $id)
    {
        $auth = auth()->user();

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        Headquarter::findOrFail($id)->delete();

        return response()->noContent();
    }
}