<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Gera o código Pix "copia e cola" (BR Code estático) com valor e identificador. */
class Pix
{
    public static function copiaECola(float $valor, string $txid): string
    {
        $chave = preg_replace('/\D/', '', config('infoinova.pix.chave'));
        $nome = Str::upper(Str::limit(Str::ascii(config('infoinova.pix.nome')), 25, ''));
        $cidade = Str::upper(Str::limit(Str::ascii(config('infoinova.pix.cidade')), 15, ''));
        $txid = Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $txid), 25, '') ?: '***';

        $conta = self::campo('00', 'br.gov.bcb.pix').self::campo('01', $chave);
        $payload = self::campo('00', '01')
            .self::campo('26', $conta)
            .self::campo('52', '0000')
            .self::campo('53', '986')
            .self::campo('54', number_format($valor, 2, '.', ''))
            .self::campo('58', 'BR')
            .self::campo('59', $nome)
            .self::campo('60', $cidade)
            .self::campo('62', self::campo('05', $txid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    private static function campo(string $id, string $valor): string
    {
        return $id.str_pad((string) strlen($valor), 2, '0', STR_PAD_LEFT).$valor;
    }

    private static function crc16(string $dados): string
    {
        $crc = 0xFFFF;
        for ($i = 0; $i < strlen($dados); $i++) {
            $crc ^= ord($dados[$i]) << 8;
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
