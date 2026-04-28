<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login e geração de token para API (extensão Chrome)
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais inválidas.'],
            ]);
        }

        // Verifica se o tenant está ativo
        if ($user->tenant && !$user->tenant->ativo) {
            throw ValidationException::withMessages([
                'email' => ['Sua clínica está com o acesso desativado. Entre em contato com o suporte.'],
            ]);
        }

        // Revoga tokens antigos para este device
        $user->tokens()->where('name', $request->device_name)->delete();

        $token = $user->createToken($request->device_name)->plainTextToken;

        $userPayload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];
        $tenantPayload = $user->tenant ? [
            'id' => $user->tenant->id,
            'nome' => $user->tenant->nome,
            'cor_primaria' => $user->tenant->cor_primaria,
            'cor_secundaria' => $user->tenant->cor_secundaria,
            'logo_path' => $user->tenant->logo_path,
        ] : null;

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user' => $userPayload,
                'tenant' => $tenantPayload,
            ],
            'message' => 'Login realizado com sucesso.',
            'token' => $token,
            'user' => $userPayload,
            'tenant' => $tenantPayload,
        ]);
    }

    /**
     * Logout (revoga token atual)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Logout realizado com sucesso.',
        ]);
    }

    /**
     * Retorna dados do usuário autenticado
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('tenant');

        $userPayload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];
        $tenantPayload = $user->tenant ? [
            'id' => $user->tenant->id,
            'nome' => $user->tenant->nome,
            'cor_primaria' => $user->tenant->cor_primaria,
            'cor_secundaria' => $user->tenant->cor_secundaria,
        ] : null;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $userPayload,
                'tenant' => $tenantPayload,
            ],
            'message' => 'Usuário autenticado.',
            'user' => $userPayload,
            'tenant' => $tenantPayload,
        ]);
    }
}
