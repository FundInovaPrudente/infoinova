<?php
namespace Tests\Feature;
use App\Models\Reserva;
use App\Models\Sala;
use App\Models\Usuario;
use Tests\TestCase;

class SalaDisponibilidadeTest extends TestCase
{
    public function test_desabilitar_e_habilitar_sala()
    {
        $admin = Usuario::where('username', 'infoinova_admin')->first();
        $this->actingAs($admin);
        $campos = fn ($x) => $x + ['tematica' => 'Teste', 'empresa_id' => 42, 'cedido' => 'NÃO', 'st_uso_proprio' => 'NÃO', 'st_pagamento' => 'pendente', 'valor_reserva' => '0,00', 'valor_total' => '0,00'];

        // reserva existente no Anfiteatro (19) antes de desabilitar
        $this->post('/reservas', $campos(['sala_id' => 19, 'datas' => [['data' => '2027-02-10', 'periodo' => 'manha']]]))->assertSessionHasNoErrors();
        $existente = Reserva::latest('id')->first();

        $r = $this->patch('/salas/19/disponibilidade', ['disponivel' => 0, 'motivo' => 'Troca do piso', 'previsao' => '2027-03-01']);
        $r->assertSessionHas('ok');
        echo "\nok: ".session('ok');
        Sala::limparCache();
        $this->assertFalse((bool) Sala::find(19)->st_disponibilidade);
        $this->assertSame('Troca do piso · previsão de volta 01/03/2027', Sala::find(19)->aviso_indisponivel);

        // listagem e telas
        $this->get('/salas')->assertSee('Troca do piso')->assertSee('Desabilitada');
        $this->get('/salas/19')->assertSee('Sala desabilitada para reserva');
        $this->get('/reservas?sala=19')->assertSee('Sala desabilitada');
        $this->get('/reservas/'.$existente->id)->assertSee('está desabilitada para reserva');

        // equipe não consegue reservar
        $this->post('/reservas', $campos(['sala_id' => 19, 'datas' => [['data' => '2027-02-11', 'periodo' => 'tarde']]]))->assertSessionHasErrors('sala_id');
        echo "\nequipe: ".session('errors')->first('sala_id');
        // mas a reserva que já existia ainda pode ser editada
        $this->put('/reservas/'.$existente->id, $campos(['sala_id' => 19, 'observacoes' => 'x', 'datas' => [['id' => $existente->datas->first()->id, 'data' => '2027-02-10', 'periodo' => 'manha']]]))->assertSessionHasNoErrors();

        // online: espaço some do catálogo como reservável
        $this->get('/espacos')->assertSee('Indisponível no momento');
        $j = $this->getJson('/espacos/anfiteatro/disponibilidade?data=2027-02-12')->json();
        $this->assertFalse(collect($j['periodos'])->contains(true));
        $cli = Usuario::where('email', 'max@empresa.com')->first();
        $this->actingAs($cli)->post('/espacos/anfiteatro/reservar', ['tematica' => 'X', 'contato_nome' => 'M', 'contato_telefone' => '1899', 'termo' => '1', 'qtd_participantes' => 10, 'datas' => [['data' => '2027-02-12', 'periodo' => 'manha']]])->assertStatus(403);
        $this->get('/espacos/anfiteatro')->assertSee('indisponível para reserva no momento')->assertSee('Troca do piso');

        // Sala de Reunião tem 3 salas: desabilitar uma mantém o espaço reservável
        $this->actingAs($admin)->patch('/salas/11/disponibilidade', ['disponivel' => 0]);
        Sala::limparCache();
        $this->actingAs($cli)->get('/espacos/sala-de-reuniao')->assertDontSee('indisponível para reserva no momento');

        // habilitar de novo
        $this->actingAs($admin)->patch('/salas/19/disponibilidade', ['disponivel' => 1])->assertSessionHas('ok');
        Sala::limparCache();
        $this->assertNull(\App\Models\SalaIndisponibilidade::where('sala_id', 19)->first());
        $this->post('/reservas', $campos(['sala_id' => 19, 'datas' => [['data' => '2027-02-11', 'periodo' => 'tarde']]]))->assertSessionHasNoErrors();
    }
}
