<?php

namespace App\Http\Controllers;

use App\Models\Afastamento;
use App\Models\Funcao;
use App\Models\Interesse;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Support\Arquivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'ativos');

        $usuarios = Usuario::with(['funcao', 'empresa'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($q) => $q->where('nome', 'like', $t)->orWhere('email', 'like', $t)->orWhere('cpf', 'like', $t)->orWhere('username', 'like', $t));
            })
            ->when($request->filled('funcao'), fn ($q) => $q->where('funcao_id', $request->integer('funcao')))
            ->when($request->filled('empresa'), fn ($q) => $q->where('empresa_id', $request->integer('empresa')))
            ->when($status === 'ativos', fn ($q) => $q->where('st_ativo', 1))
            ->when($status === 'inativos', fn ($q) => $q->where('st_ativo', 0))
            ->when($status === 'equipe', fn ($q) => $q->colaboradores()->where('st_ativo', 1))
            ->orderBy('nome')
            ->paginate(30)->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'status' => $status,
            'funcoes' => Funcao::orderBy('titulo')->pluck('titulo', 'id'),
        ]);
    }

    public function create()
    {
        return view('usuarios.form', $this->dadosForm(new Usuario(['st_ativo' => 1, 'st_reservas' => 'NÃO', 'funcao_id' => 6, 'estado' => 'SP'])));
    }

    public function store(Request $request)
    {
        $usuario = Usuario::create($this->validar($request));

        return redirect()->route('usuarios.show', $usuario)->with('ok', 'Usuário cadastrado.');
    }

    public function show(Usuario $usuario)
    {
        $usuario->load(['funcao', 'empresa']);
        $reservas = Reserva::with('sala')->withMax('datas', 'data')
            ->where('usuario_id', $usuario->id)->orderByDesc('id')->limit(8)->get();
        $afastamentos = auth()->user()->pode('afastamentos')
            ? Afastamento::with('tipo')->where('usuario_id', $usuario->id)->orderByDesc('data_inicio')->limit(8)->get()
            : collect();

        return view('usuarios.show', compact('usuario', 'reservas', 'afastamentos'));
    }

    public function edit(Usuario $usuario)
    {
        return view('usuarios.form', $this->dadosForm($usuario->load('empresa')));
    }

    public function update(Request $request, Usuario $usuario)
    {
        $usuario->update($this->validar($request, $usuario));

        return redirect()->route('usuarios.show', $usuario)->with('ok', 'Usuário atualizado.');
    }

    public function destroy(Usuario $usuario)
    {
        // Excluir apagaria em cascata reservas e afastamentos; o sistema só desativa.
        $usuario->update(['st_ativo' => 0]);

        return redirect()->route('usuarios.show', $usuario)->with('ok', 'Usuário desativado. O histórico foi mantido.');
    }

    private function dadosForm(Usuario $usuario): array
    {
        return [
            'usuario' => $usuario,
            'funcoes' => Funcao::orderBy('titulo')->pluck('titulo', 'id'),
            'interesses' => Interesse::orderBy('descricao')->pluck('descricao', 'descricao'),
        ];
    }

    private function validar(Request $request, ?Usuario $usuario = null): array
    {
        $v = $request->validate([
            'nome' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'username' => ['nullable', 'string', 'max:45', Rule::unique('usuarios', 'username')->ignore($usuario)],
            'cpf' => ['required', 'string', 'max:45', Rule::unique('usuarios', 'cpf')->ignore($usuario)],
            'rg' => ['nullable', 'string', 'max:45', Rule::unique('usuarios', 'rg')->ignore($usuario)],
            'telefone' => 'nullable|string|max:45',
            'data_nascimento' => 'nullable|date',
            'cep' => 'nullable|string|max:45',
            'logradouro' => 'nullable|string|max:255',
            'numero' => 'nullable|string|max:45',
            'complemento' => 'nullable|string|max:45',
            'bairro' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:45',
            'estado' => 'nullable|string|max:45',
            'area_atuacao' => 'nullable|string|max:255',
            'area_interesse' => 'nullable|string|max:255',
            'minibiografia' => 'nullable|string',
            'nome_responsavel' => 'nullable|string|max:255',
            'telefone_responsavel' => 'nullable|string|max:45',
            'empresa_id' => 'nullable|exists:empresas,id',
            'funcao_id' => 'required|exists:funcoes,id',
            'st_reservas' => 'required|in:SIM,NÃO',
            'senha' => [$usuario ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
            'foto' => 'nullable|image|max:4096',
        ]);
        foreach (['st_ativo', 'st_socio', 'st_palestrante'] as $c) {
            $v[$c] = $request->boolean($c) ? 1 : 0;
        }
        if (filled($v['senha'] ?? null)) {
            $v['senha'] = Hash::make($v['senha']);
        } else {
            unset($v['senha']);
        }
        if ($request->hasFile('foto')) {
            $v['foto'] = Arquivo::salvar($request->file('foto'), 'fotos', $v['nome']);
        } else {
            unset($v['foto']);
        }

        return $v;
    }
}
