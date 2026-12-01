<?php

return [
    'required' => 'Preencha o campo :attribute.',
    'required_with' => 'Preencha o campo :attribute.',
    'required_without' => 'Preencha o campo :attribute.',
    'email' => 'Informe um e-mail válido.',
    'unique' => 'Já existe um cadastro com este :attribute.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'date' => 'Informe uma data válida.',
    'after_or_equal' => 'A data de :attribute deve ser igual ou posterior a :date.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'numeric' => 'O campo :attribute deve ser um número.',
    'min' => ['string' => 'O campo :attribute deve ter pelo menos :min caracteres.', 'numeric' => 'O campo :attribute deve ser no mínimo :min.', 'array' => 'Informe ao menos :min item.'],
    'max' => ['string' => 'O campo :attribute deve ter no máximo :max caracteres.', 'numeric' => 'O campo :attribute deve ser no máximo :max.', 'file' => 'O arquivo deve ter no máximo :max KB.'],
    'exists' => 'O valor selecionado em :attribute não existe.',
    'in' => 'O valor de :attribute não é válido.',
    'mimes' => 'O arquivo deve ser do tipo: :values.',
    'image' => 'O arquivo deve ser uma imagem.',
    'file' => 'Envie um arquivo válido.',
    'date_format' => 'Use o formato :format em :attribute.',
    'array' => 'O campo :attribute é inválido.',
    'password' => ['letters' => 'A senha precisa ter letras.', 'numbers' => 'A senha precisa ter números.', 'mixed' => 'Use maiúsculas e minúsculas.', 'symbols' => 'Use ao menos um símbolo.', 'uncompromised' => 'Escolha outra senha.'],

    'attributes' => [
        'nome' => 'nome', 'email' => 'e-mail', 'senha' => 'senha', 'cpf' => 'CPF', 'rg' => 'RG', 'username' => 'usuário',
        'sala_id' => 'sala', 'usuario_id' => 'pessoa', 'empresa_id' => 'empresa', 'setor_id' => 'setor',
        'tematica' => 'temática', 'st_pagamento' => 'pagamento', 'valor_reserva' => 'valor', 'valor_total' => 'valor total',
        'datas' => 'datas', 'datas.*.data' => 'data', 'titulo' => 'título', 'data_inicio' => 'início', 'data_termino' => 'término',
        'tipo_afastamento_id' => 'tipo', 'tipo_evento_id' => 'tipo', 'data_horario_inicio' => 'início', 'data_horario_termino' => 'término',
        'descricao_breve' => 'resumo', 'descricao_detalhada' => 'descrição', 'os_setor_id' => 'setor', 'cnpj' => 'CNPJ',
        'horario_inicio' => 'horário de início', 'horario_termino' => 'horário de término', 'funcao_id' => 'função', 'st_reservas' => 'permissão de reservas',
    ],
];
