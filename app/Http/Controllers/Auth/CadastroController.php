<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Cadastro aberto para quem quer reservar espaços (vira Visitante ou Empresa). */
class CadastroController extends Controller
{
    public function form()
    {
        return view('auth.cadastro');
    }

    public function store(Request $request)
    {
        $pj = $request->input('tipo') === 'pj';
        $v = $request->validate([
            'tipo' => 'required|in:pf,pj',
            'nome' => 'required|string|max:255',
            'cpf' => ['required', 'string', 'max:45', function ($attr, $valor, $fail) {
                $n = preg_replace('/\D/', '', $valor);
                if (strlen($n) !== 11) {
                    return $fail('Informe um CPF com 11 dígitos.');
                }
                if (Usuario::whereIn('cpf', [$valor, $n, self::mascara($n, '###.###.###-##')])->exists()) {
                    $fail('Já existe uma conta com este CPF. Use "Entrar" ou fale com a equipe da Inova.');
                }
            }],
            'email' => ['required', 'email', 'max:255', function ($attr, $valor, $fail) {
                if (Usuario::where('email', $valor)->exists()) {
                    $fail('Já existe uma conta com este e-mail. Use "Entrar".');
                }
            }],
            'telefone' => 'required|string|max:45',
            'cnpj' => [$pj ? 'required' : 'nullable', 'string', 'max:45', function ($attr, $valor, $fail) use ($pj) {
                if ($pj && strlen(preg_replace('/\D/', '', (string) $valor)) !== 14) {
                    $fail('Informe um CNPJ com 14 dígitos.');
                }
            }],
            'razao_social' => [$pj ? 'required' : 'nullable', 'string', 'max:255'],
            'cep' => 'nullable|string|max:45',
            'logradouro' => 'nullable|string|max:255',
            'numero' => 'nullable|string|max:45',
            'bairro' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:45',
            'estado' => 'nullable|string|max:45',
            'senha' => ['required', 'confirmed', Password::min(8)],
        ], [
            'cnpj.required' => 'Informe o CNPJ da empresa.',
            'razao_social.required' => 'Informe a razão social da empresa.',
        ]);

        $usuario = DB::transaction(function () use ($v, $pj) {
            $cpf = self::mascara(preg_replace('/\D/', '', $v['cpf']), '###.###.###-##');
            $empresaId = null;
            if ($pj) {
                $cnpj = self::mascara(preg_replace('/\D/', '', $v['cnpj']), '##.###.###/####-##');
                $empresa = Empresa::where('cnpj', $cnpj)->first() ?? Empresa::create([
                    'cnpj' => $cnpj,
                    'razao_social' => $v['razao_social'],
                    'nome_fantasia' => $v['razao_social'],
                    'email' => $v['email'],
                    'telefone' => $v['telefone'],
                    'cep' => $v['cep'] ?? null, 'logradouro' => $v['logradouro'] ?? null, 'numero' => $v['numero'] ?? null,
                    'bairro' => $v['bairro'] ?? null, 'municipio' => $v['municipio'] ?? null, 'estado' => $v['estado'] ?? null,
                    'st_ativo' => 1, 'st_pendencia' => 0,
                    'created_by' => 'Cadastro online',
                ]);
                $empresaId = $empresa->id;
            }

            return Usuario::create([
                'nome' => $v['nome'],
                'cpf' => $cpf,
                'email' => $v['email'],
                'telefone' => $v['telefone'],
                'cep' => $v['cep'] ?? null, 'logradouro' => $v['logradouro'] ?? null, 'numero' => $v['numero'] ?? null,
                'bairro' => $v['bairro'] ?? null, 'municipio' => $v['municipio'] ?? null, 'estado' => $v['estado'] ?? null,
                'senha' => Hash::make($v['senha']),
                'funcao_id' => config('infoinova.reserva_online.'.($pj ? 'funcao_empresa' : 'funcao_visitante')),
                'empresa_id' => $empresaId,
                'st_ativo' => 1,
                'st_reservas' => 'SIM',
                'created_by' => 'Cadastro online',
            ]);
        });

        Auth::login($usuario);
        request()->session()->regenerate();

        return redirect()->intended(route('reservar.catalogo'))->with('ok', 'Conta criada! Agora é só escolher o espaço.');
    }

    private static function mascara(string $n, string $m): string
    {
        $out = '';
        $k = 0;
        for ($i = 0; $i < strlen($m); $i++) {
            $out .= $m[$i] === '#' ? ($n[$k++] ?? '') : $m[$i];
        }

        return $out;
    }
}
