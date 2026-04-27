<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isSuperAdmin()) {
            return response()->json(User::with('role', 'headquarter')->get());
        }

        if ($auth->isAdmin()) {
            return response()->json(
                User::with('role', 'headquarter')
                    ->where('headquarter_id', $auth->headquarter_id)
                    ->get()
            );
        }

        return response()->json(['message' => 'No autorizado'], 403);
    }

    public function show(Request $request, $id)
    {
        $auth = auth()->user();
        $user = User::with('role', 'headquarter')->findOrFail($id);

        if ($auth->isSuperAdmin()) {
            return response()->json($user);
        }

        if ($auth->isAdmin() && $user->headquarter_id === $auth->headquarter_id) {
            return response()->json($user);
        }

        return response()->json(['message' => 'No autorizado'], 403);
    }

    public function store(Request $request)
    {
        return response()->json(['message' => 'Estamos trabajando en esta funcionalidad'], 403);  
    }

    public function update(Request $request, $id)
    {
        $auth = auth()->user();
        $user = User::findOrFail($id);

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // Admin solo puede editar bodegueros de su propia sede
        if ($auth->isAdmin()) {
            if ($user->headquarter_id !== $auth->headquarter_id) {
                return response()->json(['message' => 'No autorizado'], 403);
            }
            if (!$user->isBodeguero()) {
                return response()->json(['message' => 'No autorizado para editar este usuario'], 403);
            }
        }

        $rules = [
            'name'      => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'id_card'    => 'sometimes|string|unique:users,id_card,' . $id,
            'address' => 'sometimes|string|max:255',
            'email'     => 'sometimes|email|unique:users,email,' . $id,
            'password'  => 'sometimes|string|min:6',
        ];

        // Solo super_admin puede cambiar rol, sede y status
        if ($auth->isSuperAdmin()) {
            $rules['role_id']        = 'sometimes|exists:roles,id';
            $rules['headquarter_id'] = 'sometimes|nullable|exists:headquarters,id';
            $rules['status']         = 'sometimes|in:active,inactive';
        }

        $validated = $request->validate($rules);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json($user->load('role', 'headquarter'));
    }

    public function destroy(Request $request, $id)
    {
        $auth = auth()->user();

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $user = User::findOrFail($id);
        $user->delete();

        return response()->noContent();
    }
}