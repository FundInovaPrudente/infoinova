<?php
namespace Tests\Feature;
use App\Models\Usuario;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiaInteiroTest extends TestCase
{
    protected function setUp(): void { parent::setUp(); config(['database.connections.sqlite.database' => '/tmp/flow.sqlite']); \DB::purge('sqlite'); Storage::fake('local'); }

    public function test_dia_inteiro_trava_o_dia()
    {
        $admin = Usuario::where('username', 'infoinova_admin')->first();
        $this->actingAs($admin);
        // reserva de dia inteiro no Auditório (sala 8) em 03/03/2027
        $this->post('/reservas', $this->campos(['datas' => [['data' => '2027-03-03', 'periodo' => 'todos']]]))->assertSessionHasNoErrors();
        // equipe: nenhum horário serve nesse dia, nem fora do expediente
        foreach ([['periodo' => 'noite'], ['horario_inicio' => '22:00', 'horario_termino' => '23:00'], ['horario_inicio' => '06:00', 'horario_termino' => '07:30']] as $h) {
            $this->post('/reservas', $this->campos(['datas' => [['data' => '2027-03-03'] + $h]]))->assertSessionHasErrors();
        }
        echo "\nequipe: ".collect(session('errors')->all())->join(' | ');
        // FotoLab-like: outra sala no mesmo dia segue livre
        $this->post('/reservas', $this->campos(['sala_id' => 19, 'datas' => [['data' => '2027-03-03', 'periodo' => 'noite']]]))->assertSessionHasNoErrors();
        // inverso: já tem manhã em 04/03, então dia inteiro não pode
        $this->post('/reservas', $this->campos(['datas' => [['data' => '2027-03-04', 'horario_inicio' => '06:00', 'horario_termino' => '07:00']]]))->assertSessionHasNoErrors();
        $this->post('/reservas', $this->campos(['datas' => [['data' => '2027-03-04', 'periodo' => 'todos']]]))->assertSessionHasErrors();
        echo "\ninverso: ".collect(session('errors')->all())->join(' | ');
        // online: nenhum período disponível e não aceita reservar
        $j = $this->getJson('/espacos/auditorio/disponibilidade?data=2027-03-03')->json();
        echo "\ndisp: ".json_encode($j);
        $this->assertFalse(collect($j['periodos'])->contains(true));
        $cli = Usuario::where('email', 'max@empresa.com')->first();
        $this->actingAs($cli)->post('/espacos/auditorio/reservar', ['tematica' => 'X', 'contato_nome' => 'M', 'contato_telefone' => '1899', 'termo' => '1', 'qtd_participantes' => 10, 'datas' => [['data' => '2027-03-03', 'periodo' => 'noite']]])->assertSessionHasErrors();
        // online dia inteiro também trava: pré-reserva de dia inteiro em 05/03 impede outro cliente na manhã
        $this->post('/espacos/auditorio/reservar', ['tematica' => 'X', 'contato_nome' => 'M', 'contato_telefone' => '1899', 'termo' => '1', 'qtd_participantes' => 10, 'datas' => [['data' => '2027-03-05', 'periodo' => 'todos']]])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/reservas', $this->campos(['datas' => [['data' => '2027-03-05', 'horario_inicio' => '22:00', 'horario_termino' => '23:00']]]));
        $j = $this->getJson('/espacos/auditorio/disponibilidade?data=2027-03-05')->json();
        $this->assertFalse(collect($j['periodos'])->contains(true));
    }

    private function campos(array $x): array
    {
        return $x + ['sala_id' => 8, 'tematica' => 'Congresso', 'empresa_id' => 42, 'cedido' => 'NÃO', 'st_uso_proprio' => 'NÃO', 'st_pagamento' => 'pendente', 'valor_reserva' => '0,00', 'valor_total' => '0,00'];
    }
}
