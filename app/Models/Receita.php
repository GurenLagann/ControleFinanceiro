<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use App\Models\Concerns\LancamentoFinanceiro;
use App\Models\Concerns\TiposNativos;
use App\Traits\Auditable;

class Receita extends Model
{
    use Auditable, LancamentoFinanceiro, TiposNativos;
    protected $connection = 'mongodb';
    protected $collection = 'receitas';

    protected $fillable = [
        'descricao',
        'valor',
        'data',
        'categoria',
        'recorrente',
        'frequencia',
        'dia_vencimento',
        'ativo',
        'origem_recorrente_id',
        'importacao_id', // identificador da linha do extrato importado (evita duplicar)
        'transferencia', // dinheiro próprio mudando de lugar: não conta nos totais
        'conciliado_com', // "Valor adicionado ... Pix no Crédito" casado com a linha da fatura
    ];

    protected $casts = [
        'valor' => 'float',
        'data' => 'date',
        'recorrente' => 'boolean',
        'transferencia' => 'boolean',
        'dia_vencimento' => 'integer',
        'ativo' => 'boolean',
    ];

    protected $attributes = [
        'recorrente' => false,
        'transferencia' => false,
        'ativo' => true,
    ];

    /** Modelos de recorrência ativos (previsão). Remove o escopo global que os esconde. */
    public function scopeRecorrentes($query)
    {
        return $query->withoutGlobalScope(self::ESCOPO_SEM_MODELOS)->where('recorrente', true)->where('ativo', true);
    }

    public function scopeNaoRecorrentes($query)
    {
        return $query->where(function($q) {
            $q->where('recorrente', false)->orWhereNull('recorrente');
        });
    }
}
