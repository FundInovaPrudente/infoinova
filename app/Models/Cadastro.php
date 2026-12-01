<?php

namespace App\Models;

/** Tabelas auxiliares que usam created_at / modified_at. */
abstract class Cadastro extends Model
{
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'modified_at';
}
