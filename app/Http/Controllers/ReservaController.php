<?php

namespace App\Http\Controllers;

use App\Models\DataAgenda;
use App\Models\Evento;
use App\Models\Reserva;
use App\Models\Sala;
use App\Support\Arquivo;
use App\Support\Formata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservaController extends Controller
{
    public function index(Request $request)
    {
        $quando = $request->query('quando', 'futuras');
        $hoje = today()->toDateString();

        $reservas = Reserva::query()
            ->with(['sala', 'empresa', 'usuario', 'setor'])
            ->withMin('datas', 'data')->withMax('datas', 'data')->withCount('datas')
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($q) => $q->where('tematica', 'like', $t)->orWhere('contato_nome', 'like', $t)
                    ->orWhereHas('empresa', fn ($e) => $e->where('nome_fantasia', 'like', $t)->orWhere('razao_social', 'like', $t))
                    ->orWhereHas('usuario', fn ($u) => $u->where('nome', 'like', $t)));
            })
            ->when($request->filled('sala'), fn ($q) => $q->where('sala_id', $request->integer('sala')))
            ->when($request->filled('pagamento'), fn ($q) => $q->where('st_pagamento', $request->pagamento))
            ->when($quando === 'futuras', fn ($q) => $q->whereHas('datas', fn ($d) => $d->where('data', '>=', $hoje)))
            ->when($quando === 'passadas', fn ($q) => $q->whereDoesntHave('datas', fn ($d) => $d->where('data', '>=', $hoje)))
            ->when($quando === 'futuras', fn ($q) => $q->orderBy('datas_min_data'), fn ($q) => $q->orderByDesc('datas_max_data'))
            ->paginate(25)->withQueryString();

        return view('reservas.index', [
            'reservas' => $reservas,
            'salas' => Sala::orderBy('nome')->get()->mapWithKeys(fn ($s) => [$s->id => $s->nome.($s->disponivel ? '' : ' (desabilitada)')]),
            'quando' => $quando,
        ]);
    }

    public function create(Request $request)
    {
        $reserva = new Reserva([
            'st_pagamento' => 'pendente',
            'cedido' => 'NÃO',
            'st_uso_proprio' => 'NÃO',
            'sala_id' => $request->integer('sala') ?: null,
        ]);
        $datas = collect([new DataAgenda(['data' => $request->query('data', today()->toDateString()), 'periodo' => 'manha'])]);

        return view('reservas.form', $this->dadosForm($reserva, $datas));
    }

    public function store(Request $request)
    {
        $reserva = DB::transaction(function () use ($request) {
            [$dados, $datas] = $this->validar($request);
            $reserva = Reserva::create($dados);
            $this->salvarDatas($reserva, $datas);

            return $reserva;
        });

        return redirect()->route('reservas.show', $reserva)->with('ok', 'Reserva criada.');
    }

    public function show(Reserva $reserva)
    {
        $reserva->load(['sala', 'datas.sala', 'empresa', 'usuario', 'setor', 'evento']);
        $salasMesmoLocal = \App\Models\Sala::whereIn('id', \App\Support\Disponibilidade::mesmoLocal((int) $reserva->sala_id))
            ->where('id', '!=', $reserva->sala_id)->get();

        return view('reservas.show', compact('reserva', 'salasMesmoLocal'));
    }

    public function edit(Reserva $reserva)
    {
        $reserva->load(['datas', 'empresa', 'usuario', 'setor', 'evento']);

        return view('reservas.form', $this->dadosForm($reserva, $reserva->datas));
    }

    public function update(Request $request, Reserva $reserva)
    {
        DB::transaction(function () use ($request, $reserva) {
            [$dados, $datas] = $this->validar($request, $reserva);
            $reserva->update($dados);
            $this->salvarDatas($reserva, $datas);
        });

        return redirect()->route('reservas.show', $reserva)->with('ok', 'Reserva atualizada.');
    }

    public function destroy(Reserva $reserva)
    {
        $reserva->delete();

        return redirect()->route('reservas.index')->with('ok', 'Reserva excluída.');
    }

    /**
     * Troca a reserva para outra sala do mesmo lugar (ex.: FotoLab por hora ⇄ por foto,
     * ou seja, sem ⇄ com fotógrafo) mantendo datas, responsável e valores.
     */
    public function trocarSala(Request $request, Reserva $reserva)
    {
        $grupo = \App\Support\Disponibilidade::mesmoLocal((int) $reserva->sala_id);
        $v = $request->validate(['sala_id' => ['required', 'integer', Rule::in($grupo)]], ['sala_id.in' => 'Essa sala não é do mesmo local.']);
        DB::transaction(function () use ($reserva, $v) {
            $reserva->update(['sala_id' => $v['sala_id']]);
            DataAgenda::where('reserva_id', $reserva->id)->update(['sala_id' => $v['sala_id']]);
        });
        $nome = \App\Models\Sala::find($v['sala_id'])->nome;

        return back()->with('ok', "Reserva trocada para {$nome}. Confira o valor, se mudou.");
    }

    public function cancelarData(Reserva $reserva, DataAgenda $data)
    {
        abort_unless($data->reserva_id === $reserva->id, 404);
        $data->update(['st_cancelamento' => $data->cancelada ? null : 'SIM']);

        return back()->with('ok', $data->cancelada ? 'Data cancelada.' : 'Data reativada.');
    }

    private function dadosForm(Reserva $reserva, $datas): array
    {
        return [
            'reserva' => $reserva,
            'datas' => $datas,
            'salas' => Sala::with('bloqueio')->orderBy('nome')->get(),
            'eventos' => Evento::orderByDesc('data_horario_inicio')->limit(80)->get()
                ->mapWithKeys(fn ($e) => [$e->id => $e->data_horario_inicio->format('d/m/Y').' — '.$e->titulo]),
        ];
    }

    private function validar(Request $request, ?Reserva $reserva = null): array
    {
        $v = $request->validate([
            'sala_id' => 'required|exists:salas,id',
            'tematica' => 'required|string|max:255',
            'usuario_id' => 'nullable|required_without:empresa_id|exists:usuarios,id',
            'empresa_id' => 'nullable|exists:empresas,id',
            'setor_id' => 'nullable|exists:setores,id',
            'evento_id' => 'nullable|exists:eventos,id',
            'contato_nome' => 'nullable|string|max:255',
            'contato_telefone' => 'nullable|string|max:45',
            'cedido' => 'required|in:SIM,NÃO',
            'st_uso_proprio' => 'required|in:SIM,NÃO',
            'st_pagamento' => ['required', Rule::in(array_keys(config('infoinova.pagamento_status')))],
            'valor_reserva' => 'required|string|max:45',
            'valor_desconto' => 'nullable|string|max:45',
            'valor_extra' => 'nullable|string|max:45',
            'valor_total' => 'required|string|max:45',
            'qtd_inscritos' => 'nullable|integer|min:0',
            'qtd_participantes' => 'nullable|integer|min:0',
            'observacoes' => 'nullable|string|max:255',
            'anexo' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'datas' => 'required|array|min:1',
            'datas.*.id' => 'nullable|integer',
            'datas.*.data' => 'required|date',
            'datas.*.periodo' => ['nullable', Rule::in(array_keys(config('infoinova.periodos')))],
            'datas.*.horario_inicio' => 'nullable|required_without:datas.*.periodo|date_format:H:i',
            'datas.*.horario_termino' => 'nullable|required_without:datas.*.periodo|date_format:H:i',
            'datas.*.cancelada' => 'nullable',
        ], [
            'usuario_id.required_without' => 'Informe a pessoa ou a empresa responsável.',
            'datas.*.horario_inicio.required_without' => 'Escolha um período ou informe o horário.',
            'datas.*.horario_termino.required_without' => 'Escolha um período ou informe o horário.',
        ]);

        $datas = collect($v['datas'])->map(fn ($d) => [
            'id' => $d['id'] ?? null,
            'data' => $d['data'],
            'periodo' => $d['periodo'] ?? null,
            'horario_inicio' => empty($d['periodo']) ? ($d['horario_inicio'] ?? null) : null,
            'horario_termino' => empty($d['periodo']) ? ($d['horario_termino'] ?? null) : null,
            'st_cancelamento' => ! empty($d['cancelada']) ? 'SIM' : null,
        ])->values();

        foreach ($datas as $i => $d) {
            if ($d['horario_inicio'] && $d['horario_termino'] && $d['horario_termino'] <= $d['horario_inicio']) {
                throw ValidationException::withMessages(["datas.$i.horario_termino" => 'O término precisa ser depois do início.']);
            }
        }
        // Sala desabilitada não aceita reserva nova (nem mudança de uma reserva para ela).
        if (Sala::estaIndisponivel((int) $v['sala_id']) && (! $reserva || (int) $reserva->sala_id !== (int) $v['sala_id'])) {
            throw ValidationException::withMessages(['sala_id' => Sala::with('bloqueio')->find($v['sala_id'])->mensagemIndisponivel().' Habilite a sala em Salas ou escolha outra.']);
        }
        $this->verificarConflitos((int) $v['sala_id'], $datas, $reserva);

        foreach (['valor_reserva', 'valor_desconto', 'valor_extra', 'valor_total'] as $campo) {
            if (filled($v[$campo] ?? null)) {
                $v[$campo] = Formata::paraBanco(Formata::numero($v[$campo]));
            }
        }
        if ($request->hasFile('anexo')) {
            $v['anexo'] = Arquivo::salvar($request->file('anexo'), 'anexos', 'anexo');
        } else {
            unset($v['anexo']);
        }
        unset($v['datas']);

        return [$v, $datas];
    }

    private function verificarConflitos(int $salaId, $datas, ?Reserva $reserva): void
    {
        $erros = [];
        foreach ($datas as $i => $d) {
            if ($d['st_cancelamento']) {
                continue;
            }
            $novo = \App\Support\Disponibilidade::faixa($d['periodo'] ?? null, ...(new DataAgenda($d))->intervalo());
            $outros = DataAgenda::with('reserva')
                ->whereIn('sala_id', \App\Support\Disponibilidade::mesmoLocal($salaId))->whereDate('data', $d['data'])
                ->where(fn ($q) => $q->whereNull('st_cancelamento')->orWhere('st_cancelamento', '!=', 'SIM'))
                ->when($reserva, fn ($q) => $q->where(fn ($q) => $q->whereNull('reserva_id')->orWhere('reserva_id', '!=', $reserva->id)))
                ->get();
            foreach ($outros as $o) {
                [$ini, $fim] = $o->intervalo();
                $faixa = \App\Support\Disponibilidade::faixa($o->periodo, $ini, $fim);
                if ($novo[0] < $faixa[1] && $faixa[0] < $novo[1]) {
                    $quem = $o->reserva?->titulo ?? 'outra reserva';
                    $dia = Formata::data($d['data']);
                    $erros["datas.$i.data"] = $faixa === \App\Support\Disponibilidade::DIA_TODO
                        ? "Sala reservada o dia inteiro em {$dia}: {$quem}. Não dá para reservar nenhum horário nesse dia."
                        : ($novo === \App\Support\Disponibilidade::DIA_TODO
                            ? "Não dá para reservar o dia inteiro em {$dia}: a sala já tem reserva das {$ini} às {$fim} ({$quem})."
                            : "Sala ocupada em {$dia} ({$ini}–{$fim}): {$quem}.");
                    break;
                }
            }
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    private function salvarDatas(Reserva $reserva, $datas): void
    {
        $manter = [];
        foreach ($datas as $d) {
            $campos = collect($d)->except('id')->all() + ['sala_id' => $reserva->sala_id];
            $existente = $d['id'] ? $reserva->datas()->whereKey($d['id'])->first() : null;
            if ($existente) {
                $existente->update($campos);
                $manter[] = $existente->id;
            } else {
                $manter[] = $reserva->datas()->create($campos)->id;
            }
        }
        DataAgenda::where('reserva_id', $reserva->id)->whereNotIn('id', $manter)->delete();
    }
}
