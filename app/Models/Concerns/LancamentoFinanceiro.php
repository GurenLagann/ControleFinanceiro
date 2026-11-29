<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Receitas e despesas: por padrão as consultas veem só lançamentos reais.
 *
 * - Modelos de recorrência (recorrente = true) são só previsão: ficam fora.
 *   Use ->recorrentes() (escopo local do model) para obtê-los.
 * - Transferências (dinheiro próprio mudando de lugar) ficam fora dos totais.
 *   Use ::comTransferencias() onde elas devem aparecer (lista, exportação).
 * - ::todos() remove os dois filtros (CRUD por id, backup, detecção de duplicados).
 */
trait LancamentoFinanceiro
{
    public const ESCOPO_SEM_MODELOS = 'sem_modelos_recorrentes';
    public const ESCOPO_SEM_TRANSFERENCIAS = 'sem_transferencias';

    protected static function bootLancamentoFinanceiro(): void
    {
        static::addGlobalScope(self::ESCOPO_SEM_MODELOS, fn (Builder $q) => $q->where('recorrente', '!=', true));
        static::addGlobalScope(self::ESCOPO_SEM_TRANSFERENCIAS, fn (Builder $q) => $q->where('transferencia', '!=', true));
    }

    public static function comTransferencias(): Builder
    {
        return static::withoutGlobalScope(self::ESCOPO_SEM_TRANSFERENCIAS);
    }

    public static function todos(): Builder
    {
        return static::withoutGlobalScopes([self::ESCOPO_SEM_MODELOS, self::ESCOPO_SEM_TRANSFERENCIAS]);
    }
}
