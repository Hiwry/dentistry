<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();
        if (!$admin->isAdmin()) {
            return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
                ->with('error', 'Apenas administradores podem cadastrar novos usuários.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->where(function ($query) use ($admin) {
                    return $query->where('tenant_id', $admin->tenant_id)
                        ->whereNull('deleted_at');
                }),
            ],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['admin', 'dentista', 'recepcionista'])],
        ]);

        User::create([
            'tenant_id' => $admin->tenant_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
            ->with('success', 'Usuário cadastrado com sucesso!');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $admin = Auth::user();
        if (!$admin->isAdmin()) {
            return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
                ->with('error', 'Apenas administradores podem editar usuários.');
        }

        if ($user->tenant_id !== $admin->tenant_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id)->where(function ($query) use ($admin) {
                    return $query->where('tenant_id', $admin->tenant_id)
                        ->whereNull('deleted_at');
                }),
            ],
            'role' => ['required', Rule::in(['admin', 'dentista', 'recepcionista'])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
            ->with('success', 'Usuário atualizado com sucesso!');
    }

    public function destroy(User $user): RedirectResponse
    {
        $admin = Auth::user();
        if (!$admin->isAdmin()) {
            return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
                ->with('error', 'Apenas administradores podem remover usuários.');
        }

        if ($user->tenant_id !== $admin->tenant_id) {
            abort(403);
        }

        if ($user->id === $admin->id) {
            return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
                ->with('error', 'Você não pode excluir seu próprio usuário.');
        }

        $user->delete();

        return redirect()->route('configuracoes.index', ['tab' => 'usuarios'])
            ->with('success', 'Usuário removido com sucesso!');
    }
}
