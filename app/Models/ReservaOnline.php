<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Storage;

class ReservaOnline extends Eloquent
{
    protected $table = 'reservas_online';
    protected $guarded = ['id'];

    public const STATUS = [
        'pre_reserva' => ['Aguardando pagamento', 'warn'],
        'em_analise' => ['Pagamento em análise', 'info'],
        'confirmada' => ['Confirmada', 'ok'],
        'cancelada' => ['Cancelada', 'bad'],
        'expirada' => ['Expirada', ''],
    ];

    /** Status que seguram a sala (ninguém mais consegue reservar o horário). */
    public const ATIVOS = ['pre_reserva', 'em_analise'];

    protected $casts = [
        'expira_em' => 'datetime',
        'comprovante_em' => 'datetime',
        'confirmada_em' => 'datetime',
        'cancelada_em' => 'datetime',
        'valor_total' => 'decimal:2',
        'valor_unitario' => 'decimal:2',
        'unidades' => 'decimal:2',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function espaco()
    {
        return $this->belongsTo(Espaco::class);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function datas()
    {
        return $this->hasMany(ReservaOnlineData::class)->orderBy('data')->orderBy('horario_inicio');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? '';
    }

    public function getAtivaAttribute(): bool
    {
        return in_array($this->status, self::ATIVOS);
    }

    public function getComprovanteEhImagemAttribute(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp)$/i', (string) $this->comprovante);
    }

    /** Pré-reservas sem comprovante cujo prazo passou viram "expirada" e liberam a sala. */
    public static function expirarVencidas(): int
    {
        return static::where('status', 'pre_reserva')->where('expira_em', '<', now())
            ->update(['status' => 'expirada', 'updated_at' => now()]);
    }

    public static function novoCodigo(): string
    {
        $ano = now()->year;
        $ultimo = static::where('codigo', 'like', "R$ano-%")->max('codigo');
        $n = $ultimo ? (int) substr($ultimo, -4) + 1 : 1;

        return sprintf('R%d-%04d', $ano, $n);
    }

    public function apagarComprovante(): void
    {
        if ($this->comprovante) {
            Storage::disk('local')->delete($this->comprovante);
        }
    }
}
