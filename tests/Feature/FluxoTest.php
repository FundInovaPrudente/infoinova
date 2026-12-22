<?php
namespace Tests\Feature;
use App\Models\{Usuario, Reserva, DataAgenda, OrdemServico, Afastamento, TipoAfastamento};
use Tests\TestCase;

class FluxoTest extends TestCase
{
    protected function setUp(): void { parent::setUp(); config(['database.connections.sqlite.database' => '/tmp/flow.sqlite']); \DB::purge('sqlite'); }

    public function test_fluxos()
    {
        $admin = Usuario::where('username', 'infoinova_admin')->first();
        $this->post('/login', ['login' => 'infoinova_admin', 'senha' => 'errada'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'infoinova_admin', 'senha' => 'teste123'])->assertRedirect('/');
        $this->actingAs($admin);

        $base = ['sala_id' => 20, 'tematica' => 'Teste podcast', 'empresa_id' => 42, 'cedido' => 'NÃO', 'st_uso_proprio' => 'NÃO', 'st_pagamento' => 'pendente', 'valor_reserva' => '45,00', 'valor_total' => '1.090,5'];
        // conflito: InovaCast 30/11 19-20 já ocupado
        $r = $this->post('/reservas', $base + ['datas' => [['data' => '2026-11-30', 'horario_inicio' => '19:30', 'horario_termino' => '21:00']]]);
        $r->assertSessionHasErrors('datas.0.data'); echo "\nconflito: ".session('errors')->first('datas.0.data');
        $r = $this->post('/reservas', $base + ['datas' => [['data' => '2026-12-20', 'periodo' => 'manha'], ['data' => '2026-12-21', 'horario_inicio' => '14:00', 'horario_termino' => '16:00']]]);
        $r->assertSessionHasNoErrors();
        $res = Reserva::latest('id')->first();
        echo "\nnova: {$res->id} total={$res->valor_total} by={$res->created_by} datas=".$res->datas()->count()." sala=".$res->datas->pluck('sala_id')->join(',');
        $d1 = $res->datas->first();
        $this->put("/reservas/{$res->id}", $base + ['tematica' => 'Editado', 'datas' => [['id' => $d1->id, 'data' => '2026-12-22', 'periodo' => 'tarde', 'cancelada' => '1']]])->assertSessionHasNoErrors();
        $res->refresh(); echo "\nedit: {$res->tematica} datas=".$res->datas()->count()." canc=".$res->datas->first()->st_cancelamento." mod_by={$res->modified_by}";
        $this->patch("/reservas/{$res->id}/datas/{$d1->id}/cancelamento")->assertRedirect();
        echo " apos toggle=".var_export(DataAgenda::find($d1->id)->st_cancelamento, true);
        $this->delete("/reservas/{$res->id}")->assertRedirect('/reservas');

        $this->post('/afastamentos', ['usuario_id' => 1737, 'tipo_afastamento_id' => 13, 'data_inicio' => '2026-12-01'])->assertSessionHasNoErrors();
        $a = Afastamento::latest('id')->first(); echo "\nafast: dias={$a->dias} termino={$a->data_termino->toDateString()}";

        $this->post('/ordens-servico', ['descricao_breve' => 'Lampada', 'descricao_detalhada' => 'Sala 12', 'os_setor_id' => 1])->assertSessionHasNoErrors();
        $os = OrdemServico::latest('id')->first();
        $this->post("/ordens-servico/{$os->id}/andamentos", ['status' => 'concluida', 'texto' => 'Trocada'])->assertSessionHasNoErrors();
        $os->refresh(); echo "\nos: {$os->status} resp={$os->responsavel_id} final={$os->descricao_final} hist=".$os->andamentos()->count();

        $this->post('/visitas', ['titulo' => 'Escola X', 'empresa_id' => 42, 'datas' => [['data' => '2026-12-03', 'horario_inicio' => '09:00', 'horario_termino' => '11:00']]])->assertSessionHasNoErrors();
        $this->post('/eventos', ['titulo' => 'Ev', 'data_horario_inicio' => '2026-12-05T09:00', 'data_horario_termino' => '2026-12-05T12:00', 'st_ativo' => 1])->assertSessionHasNoErrors();
        $this->post('/salas', ['nome' => 'Sala Teste', 'capacidade' => 5, 'projetor' => 1])->assertSessionHasNoErrors();
        $this->post('/empresas', ['razao_social' => 'ACME LTDA', 'cnpj' => '11.111.111/0001-11', 'st_ativo' => 1])->assertSessionHasNoErrors();
        $e = \App\Models\Empresa::latest('id')->first();
        $this->post("/empresas/{$e->id}/setores", ['setor' => 'RH'])->assertSessionHasNoErrors();
        $this->post("/empresas/{$e->id}/contratos", ['modalidade_id' => 17, 'data_inicio' => '2026-12-01', 'dia_vencimento' => 10])->assertSessionHasNoErrors();
        $this->post('/usuarios', ['nome' => 'Fulano Teste', 'email' => 'f@t.com', 'cpf' => '000.000.000-99', 'funcao_id' => 6, 'st_reservas' => 'NÃO', 'senha' => 'abc12345', 'senha_confirmation' => 'abc12345', 'st_ativo' => 1])->assertSessionHasNoErrors();
        $this->post('/vistorias', ['data' => '2026-11-30', 'horario_inicio' => '07:00', 'horario_termino' => '19:00', 'usuario_id' => 1741, 'area_externa_a' => 'ok'])->assertSessionHasNoErrors();
        $this->delete('/configuracoes/tipos-afastamento/13')->assertSessionHas('erro');
        $this->post('/configuracoes/tipos-evento', ['valor' => 'Hackathon'])->assertSessionHasNoErrors();
        $this->post('/configuracoes/setores-os', ['setor_id' => 2, 'usuario_id' => 1])->assertSessionHasNoErrors();
        $this->get('/relatorios/reservas?formato=csv')->assertOk();
        $this->put('/perfil', ['email' => $admin->email, 'senha_atual' => 'teste123', 'senha' => 'novaSenha1', 'senha_confirmation' => 'novaSenha1'])->assertSessionHasNoErrors();

        $gestor = Usuario::where('username', 'gabriellychm')->first();
        $this->actingAs($gestor);
        $this->get('/agenda')->assertOk();
        $this->get('/abonos')->assertForbidden();
        $this->get('/afastamentos')->assertOk();
        $html = $this->get('/')->assertOk()->getContent();
        echo "\ngestor menu agenda link: ".(str_contains($html, '>                                 Agenda') ? 's' : 'n');
        $visit = Usuario::where('funcao_id', 6)->first();
        \Auth::logout();
        $visit->senha = bcrypt('x'); $visit->save();
        $this->post('/login', ['login' => $visit->email, 'senha' => 'x'])->assertRedirect(); $this->get('/')->assertRedirect('/espacos');
        echo "\nok\n";
    }
}
