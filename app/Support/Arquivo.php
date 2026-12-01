<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Arquivo
{
    /** URL pública de um arquivo (novo em storage/public ou do sistema antigo). */
    public static function url(string $pasta, ?string $nome): ?string
    {
        if (blank($nome)) {
            return null;
        }
        if (Storage::disk('public')->exists("$pasta/$nome")) {
            return Storage::disk('public')->url("$pasta/$nome");
        }
        $legado = config('infoinova.legacy_url');

        return $legado ? rtrim($legado, '/')."/$pasta/".rawurlencode($nome) : null;
    }

    public static function salvar(UploadedFile $arquivo, string $pasta, string $prefixo): string
    {
        $nome = Str::slug($prefixo, '_').'_'.time().'.'.strtolower($arquivo->getClientOriginalExtension());
        $arquivo->storeAs($pasta, $nome, 'public');

        return $nome;
    }
}
