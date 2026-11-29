<?php

namespace App\Models;

use Carbon\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use App\Models\Concerns\TiposNativos;
use App\Traits\Auditable;

class Meta extends Model
{
    use Auditable, TiposNativos;
    protected $connection = 'mongodb';
    protected $collection = 'metas';

    protected $fillable = [
        'titulo',
        'descricao',
        'valor_alvo',
        'valor_atual',
        'data_inicio',
        'data_fim',
        'categoria',
        'tipo', // 'economia', 'limite_gasto', 'receita'
        'ativo',
        'contribuicoes', // array embedded de aportes manuais
        'fonte', // 'automatica' (pelos lançamentos) ou 'aportes' (manual); nunca as duas somadas
    ];

    public const FONTE_AUTOMATICA = 'automatica';
    public const FONTE_APORTES = 'aportes';

    protected $casts = [
        'valor_alvo' => 'float',
        'valor_atual' => 'float',
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'ativo' => 'boolean',
    ];

    protected $attributes = [
        'ativo' => true,
        'valor_atual' => 0,
    ];

    public function getSomaContribuicoesAttribute(): float
    {
        return collect($this->contribuicoes ?? [])->sum('valor');
    }

    /**
     * De onde vem o progresso. Limite de gasto é sempre pelos lançamentos; metas antigas
     * (sem o campo) também.
     */
    public function getFonteAttribute($valor): string
    {
        if ($this->tipo === 'limite_gasto' || $valor !== self::FONTE_APORTES) {
            return self::FONTE_AUTOMATICA;
        }

        return self::FONTE_APORTES;
    }

    public function getPorAportesAttribute(): bool
    {
        return $this->fonte === self::FONTE_APORTES;
    }

    /**
     * Valor que conta para a meta: aportes OU lançamentos (somar os dois contava o mesmo
     * dinheiro duas vezes quando a receita também era registrada como aporte).
     */
    public function getValorTotalAttribute(): float
    {
        return $this->por_aportes ? $this->soma_contribuicoes : (float) $this->valor_atual;
    }

    public function getProgressoAttribute()
    {
        if ($this->valor_alvo <= 0) return 0;
        return min(100, ($this->valor_total / $this->valor_alvo) * 100);
    }

    /**
     * Dias inteiros até o fim do prazo (0 no último dia e depois dele).
     */
    public function getDiasRestantesAttribute(): ?int
    {
        if (!$this->data_fim) return null;
        return max(0, (int) Carbon::today()->diffInDays($this->data_fim->copy()->startOfDay(), false));
    }

    /**
     * A meta só vence depois do último dia do prazo.
     */
    public function getVencidaAttribute(): bool
    {
        return $this->data_fim !== null && $this->data_fim->copy()->startOfDay()->lt(Carbon::today());
    }

    public function getStatusAttribute()
    {
        if ($this->progresso >= 100) return 'concluida';
        if ($this->vencida) return 'vencida';
        if ($this->dias_restantes <= 7) return 'urgente';
        return 'em_andamento';
    }
}
