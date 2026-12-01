<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PerfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('perfil', ['usuario' => $request->user()]);
    }

    public function update(Request $request)
    {
        $usuario = $request->user();
        $dados = $request->validate([
            'email' => 'required|email|max:255',
            'telefone' => 'nullable|string|max:45',
            'senha_atual' => 'nullable|required_with:senha|string',
            'senha' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($request->filled('senha')) {
            if (! Hash::check($dados['senha_atual'], $usuario->senha)) {
                return back()->withErrors(['senha_atual' => 'A senha atual não confere.']);
            }
            $usuario->senha = Hash::make($dados['senha']);
        }

        $usuario->fill(['email' => $dados['email'], 'telefone' => $dados['telefone'] ?? null])->save();

        return back()->with('ok', 'Perfil atualizado.');
    }
}
