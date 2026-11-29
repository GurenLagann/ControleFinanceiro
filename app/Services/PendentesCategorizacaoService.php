<?php

namespace App\Services;

use App\Models\Despesa;
use App\Models\Receita;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lançamentos reais (sem modelos de recorrência e sem transferências) ainda sem categoria.
 */
class PendentesCategorizacaoService
{
    public const LIMITE = 200;

    public static function consulta(string $model): Builder
    {
        return $model::query()->where(fn ($q) => $q->whereNull('categoria')->orWhere('categoria', ''));
    }

    public static function contar(): int
    {
        return self::consulta(Receita::class)->count() + self::consulta(Despesa::class)->count();
    }

    /**
     * @return array{itens: array<int, array>, total: int}  os mais recentes primeiro, até LIMITE
     */
    public static function listar(): array
    {
        $itens = [];
        foreach (['receita' => Receita::class, 'despesa' => Despesa::class] as $tipo => $model) {
            foreach (self::consulta($model)->get(['descricao', 'valor', 'data', 'categoria']) as $l) {
                $itens[] = [
                    'indice' => $tipo . ':' . $l->_id,
                    'data' => $l->data,
                    'tipo' => $tipo,
                    'descricao' => (string) $l->descricao,
                    'valor' => (float) $l->valor,
                    'categoria' => null,
                ];
            }
        }

        usort($itens, fn ($a, $b) => ($b['data']?->timestamp ?? 0) <=> ($a['data']?->timestamp ?? 0));

        return ['itens' => array_slice($itens, 0, self::LIMITE), 'total' => count($itens)];
    }
}
