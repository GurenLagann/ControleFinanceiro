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
    ];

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

    public function getValorTotalAttribute(): float
    {
        return $this->valor_atual + $this->soma_contribuicoes;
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
