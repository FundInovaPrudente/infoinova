<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Formata
{
    /** "1.234,50" -> 1234.5 */
    public static function numero(?string $valor): float
    {
        if (blank($valor)) {
            return 0.0;
        }
        $v = preg_replace('/[^\d,.-]/', '', $valor);
        if (str_contains($v, ',')) {
            $v = str_replace(['.', ','], ['', '.'], $v);
        }

        return (float) $v;
    }

    public static function moeda(float|string|null $valor): string
    {
        $n = is_string($valor) ? self::numero($valor) : (float) $valor;

        return 'R$ '.number_format($n, 2, ',', '.');
    }

    /** 1234.5 -> "1234,50" (formato gravado no banco) */
    public static function paraBanco(float $n): string
    {
        return number_format($n, 2, ',', '');
    }

    public static function data($data, string $formato = 'd/m/Y'): string
    {
        if (blank($data)) {
            return '—';
        }
        $c = $data instanceof Carbon ? $data : Carbon::parse($data);

        return $c->year < 1900 ? '—' : $c->format($formato);
    }

    public static function hora(?string $h): string
    {
        return $h ? str_replace(':', 'h', substr($h, 0, 5)) : '';
    }
}
