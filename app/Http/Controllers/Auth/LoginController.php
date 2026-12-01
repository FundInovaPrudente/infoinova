<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function entrar(Request $request)
    {
        $dados = $request->validate([
            'login' => 'required|string',
            'senha' => 'required|string',
        ]);

        $chave = 'login:'.mb_strtolower($dados['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($chave, 6)) {
            throw ValidationException::withMessages([
                'login' => 'Muitas tentativas. Tente de novo em '.RateLimiter::availableIn($chave).' segundos.',
            ]);
        }

        $login = trim($dados['login']);
        $usuario = Usuario::where('username', $login)->orWhere('email', $login)->first();

        if (! $usuario || ! Hash::check($dados['senha'], $usuario->senha)) {
            RateLimiter::hit($chave);
            throw ValidationException::withMessages(['login' => 'Usuário ou senha incorretos.']);
        }

        if (! $usuario->podeEntrar()) {
            throw ValidationException::withMessages(['login' => 'Seu acesso ao sistema não está liberado. Fale com a administração.']);
        }

        RateLimiter::clear($chave);
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    public function sair(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
