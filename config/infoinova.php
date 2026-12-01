<?php

return [

    /*
    | Endereço onde ficam os arquivos enviados pelo sistema antigo (fotos,
    | atestados, anexos). Se um arquivo não existir em storage/app/public,
    | o sistema monta o link usando esta URL + pasta + nome do arquivo.
    | Ex.: https://infoinova.com.br/files
    */
    'legacy_url' => env('INFOINOVA_LEGACY_URL'),

    // Empresa "dona" do sistema (colaboradores). 42 = Fundação Inova Prudente.
    'empresa_casa_id' => (int) env('INFOINOVA_EMPRESA_CASA', 42),

    // Tipo de afastamento que conta como abono.
    'tipo_abono_id' => 13,

    // Horários usados quando a reserva foi feita por período.
    'periodos' => [
        'manha' => ['label' => 'Manhã', 'inicio' => '08:00', 'fim' => '12:00'],
        'tarde' => ['label' => 'Tarde', 'inicio' => '13:00', 'fim' => '18:00'],
        'noite' => ['label' => 'Noite', 'inicio' => '19:00', 'fim' => '22:00'],
        'manha+tarde' => ['label' => 'Manhã e tarde', 'inicio' => '08:00', 'fim' => '18:00'],
        'todos' => ['label' => 'Dia inteiro', 'inicio' => '08:00', 'fim' => '22:00'],
    ],

    /*
    | Módulos que cada função (tabela `funcoes`) pode acessar.
    | '*' = tudo. Funções fora desta lista não conseguem entrar no sistema.
    */
    'permissoes' => [
        'admin' => ['*'],
        'gestor' => ['inicio', 'usuarios', 'afastamentos', 'empresas', 'eventos', 'reservas', 'salas', 'visitas', 'vistorias', 'os', 'relatorios', 'configuracoes'],
        'coworking' => ['inicio', 'agenda', 'reservas', 'salas', 'empresas', 'usuarios', 'visitas', 'os'],
        'eventos' => ['inicio', 'agenda', 'reservas', 'salas', 'eventos', 'visitas', 'empresas', 'usuarios', 'os'],
        'financeiro' => ['inicio', 'agenda', 'reservas', 'empresas', 'relatorios', 'os'],
        'manutencao' => ['inicio', 'agenda', 'vistorias', 'os'],
        'colaborador' => ['inicio', 'agenda', 'os'],
    ],

    'modulos' => [
        'inicio' => 'Início',
        'agenda' => 'Agenda',
        'reservas' => 'Reservas',
        'salas' => 'Salas',
        'eventos' => 'Eventos',
        'visitas' => 'Visitas técnicas',
        'usuarios' => 'Usuários',
        'empresas' => 'Empresas',
        'afastamentos' => 'Afastamentos',
        'abonos' => 'Abonos',
        'vistorias' => 'Vistorias',
        'os' => 'Ordens de serviço',
        'relatorios' => 'Relatórios',
        'configuracoes' => 'Configurações',
    ],

    'os_status' => [
        'aguardando' => 'Aguardando',
        'em_andamento' => 'Em andamento',
        'concluida' => 'Concluída',
        'cancelada' => 'Cancelada',
    ],

    'pagamento_status' => [
        'pendente' => 'Pendente',
        'confirmado' => 'Confirmado',
        'isento' => 'Isento',
    ],
];
