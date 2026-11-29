<?php

namespace App\Services;

use App\Models\Despesa;
use App\Models\Meta;
use App\Models\Receita;
use Carbon\Carbon;

class MetaService
{
    /**
     * Recalcula o valor das metas pelos lançamentos. save() só grava quando o valor mudou.
     */
    public function atualizarTodas(): void
    {
        foreach (Meta::where('ativo', true)->get() as $meta) {
            $this->atualizarValor($meta);
        }
    }

    public function atualizarValor(Meta $meta): void
    {
        if ($meta->por_aportes) {
            // Progresso vem só dos aportes; o valor calculado não é usado.
            $meta->valor_atual = 0;
            $meta->save();

            return;
        }

        $dataInicio = $meta->data_inicio ?? Carbon::now()->startOfMonth();
        $dataFim = $meta->data_fim ?? Carbon::now()->endOfMonth();

        if ($meta->tipo === 'economia') {
            // Meta de economia: receitas - despesas no periodo
            $receitas = Receita::whereBetween('data', [$dataInicio, $dataFim])->sum('valor');
            $despesas = Despesa::whereBetween('data', [$dataInicio, $dataFim])->sum('valor');
            $meta->valor_atual = max(0, $receitas - $despesas);
        } elseif ($meta->tipo === 'limite_gasto') {
            // Meta de limite: total de despesas no periodo (quanto menor, melhor)
            $despesas = Despesa::whereBetween('data', [$dataInicio, $dataFim]);
            if ($meta->categoria) {
                $despesas = $despesas->where('categoria', $meta->categoria);
            }
            $meta->valor_atual = $despesas->sum('valor');
        } elseif ($meta->tipo === 'receita') {
            // Meta de receita: total de receitas no periodo
            $receitas = Receita::whereBetween('data', [$dataInicio, $dataFim]);
            if ($meta->categoria) {
                $receitas = $receitas->where('categoria', $meta->categoria);
            }
            $meta->valor_atual = $receitas->sum('valor');
        }

        $meta->save();
    }
}
