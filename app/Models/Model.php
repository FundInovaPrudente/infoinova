<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model as Eloquent;

abstract class Model extends Eloquent
{
    use Auditavel;

    const CREATED_AT = 'created';
    const UPDATED_AT = 'modified';

    protected $guarded = ['id'];

    /** Colunas de auditoria existentes na tabela. */
    protected array $auditoria = ['created_by', 'modified_by'];
}
