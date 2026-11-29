<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use App\Models\Concerns\LancamentoFinanceiro;
use App\Models\Concerns\TiposNativos;
use App\Traits\Auditable;

class Despesa extends Model
{
    use Auditable, LancamentoFinanceiro, TiposNativos;
    protected $connection = 'mongodb';
    protected $collection = 'despesas';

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
        // Campos de parcelamento
        'parcelado',
        'parcela_atual',
        'total_parcelas',
        'valor_total',
        'grupo_parcela_id',
        'cartao_id',
        // Adiantamento de parcela: 'data' passa a ser a do pagamento,
        // o vencimento original fica guardado aqui.
        'data_vencimento_original',
        'adiantada_em',
        'importacao_id', // identificador da linha do extrato importado (evita duplicar)
        'transferencia', // dinheiro próprio mudando de lugar: não conta nos totais
        'fatura_vencimento', // linha importada de fatura de cartão: vencimento dessa fatura
        'conciliado_com', // lançamento do extrato casado com uma linha de fatura (Pix no Crédito)
    ];

    protected $casts = [
        'valor' => 'float',
        'valor_total' => 'float',
        'data' => 'date',
        'data_vencimento_original' => 'date',
        'fatura_vencimento' => 'date',
        'adiantada_em' => 'datetime',
        'recorrente' => 'boolean',
        'transferencia' => 'boolean',
        'parcelado' => 'boolean',
        'dia_vencimento' => 'integer',
        'parcela_atual' => 'integer',
        'total_parcelas' => 'integer',
        'ativo' => 'boolean',
    ];

    protected $attributes = [
        'recorrente' => false,
        'transferencia' => false,
        'parcelado' => false,
        'ativo' => true,
    ];

    /** Modelos de recorrência ativos (previsão). Remove o escopo global que os esconde. */
    public function scopeRecorrentes($query)
    {
        return $query->withoutGlobalScope(self::ESCOPO_SEM_MODELOS)->where('recorrente', true)->where('ativo', true);
    }

    public function scopeParceladas($query)
    {
        return $query->where('parcelado', true);
    }

    public function getDescricaoCompletaAttribute()
    {
        if ($this->parcelado && $this->total_parcelas > 1) {
            return $this->descricao . ' (' . $this->parcela_atual . '/' . $this->total_parcelas . ')';
        }
        return $this->descricao;
    }
}
