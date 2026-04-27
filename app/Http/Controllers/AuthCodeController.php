<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthCodeController extends Controller
{

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'                  => 'required|string|max:100',
            'last_name'             => 'required|string|max:100',
            'id_card'                => 'required|string|unique:users,id_card',
            'address'             => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email',
            'headquarter_id'        => 'nullable|exists:headquarters,id',
            'password'              => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required|string|min:6',
        ]);

        $bodeguero = Role::where('name', 'bodeguero')->first();

        $user = User::create([
            'name'              => $validated['name'],
            'last_name'         => $validated['last_name'],
            'id_card'            => $validated['id_card'],
            'address'         => $validated['address'],
            'email'             => $validated['email'],
            'password'          => Hash::make($validated['password']),
            'role_id'           => $bodeguero->id,
            'headquarter_id'    => $validated['headquarter_id'] ?? null,
            'status'            => 'inactive',
            'email_verified_at'=> now(),
        ]);

        return response()->json([
            'message' => 'Usuario registrado correctamente',
            'user'    => $user->load('role', 'headquarter'),
        ], 201);
    }

    // ── CAMBIO DE CONTRASEÑA (USUARIO AUTENTICADO) ────────────────────────

    public function changePassword(Request $request)
    {
        $auth = auth()->user();

        $request->validate([
            'current_password'      => 'required|string',
            'password'              => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required|string|min:6',
        ]);

        if (!Hash::check($request->current_password, $auth->password)) {
            return response()->json(['message' => 'La contraseña actual es incorrecta'], 422);
        }

        $auth->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Contraseña cambiada correctamente'
        ]);
    }
}