<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Preenche created_by / modified_by com o nome de quem está logado,
 * como o sistema antigo fazia. Cada model diz quais colunas existem
 * em $auditoria.
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::creating(function ($model) {
            $nome = Auth::user()?->nome ?? 'Sistema';
            if (in_array('created_by', $model->auditoria ?? [])) {
                $model->created_by ??= $nome;
            }
        });

        static::saving(function ($model) {
            if ($model->exists && in_array('modified_by', $model->auditoria ?? [])) {
                $model->modified_by = Auth::user()?->nome ?? 'Sistema';
            }
        });
    }
}
