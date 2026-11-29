<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Meta;
use App\Models\Receita;
use Carbon\Carbon;

/**
 * Alertas automáticos (vencimentos, metas, orçamento, assinaturas). Roda pelo comando
 * agendado financas:gerar-alertas; cada alerta é criado no máximo uma vez por período.
 */
class AlertasAutomaticosService
{
    /**
     * @return int quantos alertas foram criados
     */
    public function gerar(): int
    {
        $antes = Alerta::count();

        // O alerta de limite usa o valor da meta: recalcula antes, sem depender da visita a Metas.
        (new MetaService())->atualizarTodas();

        $this->criar();

        return Alerta::count() - $antes;
    }

    private function criar(): void
    {
        $hoje = Carbon::today();
        $proximosDias = Carbon::today()->addDays(7);

        // Alertas de despesas recorrentes proximas do vencimento
        $despesasRecorrentes = Despesa::todos()->where('recorrente', true)
            ->where('ativo', true)
            ->whereNotNull('dia_vencimento')
            ->get();

        foreach ($despesasRecorrentes as $despesa) {
            $diaVencimento = $despesa->dia_vencimento;
            // Dia 31 num mês de 30 dias vence no dia 30 (não no dia 1º do mês seguinte).
            $dataVencimento = Carbon::today()->day(min($diaVencimento, Carbon::today()->daysInMonth));

            if ($dataVencimento->lt(Carbon::today())) {
                $proximoMes = Carbon::today()->startOfMonth()->addMonthNoOverflow();
                $dataVencimento = $proximoMes->day(min($diaVencimento, $proximoMes->daysInMonth));
            }

            if ($dataVencimento->between($hoje, $proximosDias)) {
                // Verificar se ja existe alerta para esta despesa neste mes
                $alertaExistente = Alerta::where('referencia_tipo', 'despesa')
                    ->where('referencia_id', $despesa->_id)
                    ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Vencimento Proximo',
                        'mensagem' => "A despesa '{$despesa->descricao}' vence em " . $dataVencimento->format('d/m'),
                        'tipo' => 'vencimento',
                        'data_alerta' => $dataVencimento,
                        'referencia_tipo' => 'despesa',
                        'referencia_id' => $despesa->_id,
                    ]);
                }
            }
        }

        // Alertas de metas proximas do vencimento ou ultrapassadas
        $metas = Meta::where('ativo', true)->get();

        foreach ($metas as $meta) {
            if ($meta->tipo === 'limite_gasto' && $meta->valor_atual > $meta->valor_alvo) {
                $alertaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'limite')
                    ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Limite Ultrapassado',
                        'mensagem' => "A meta '{$meta->titulo}' ultrapassou o limite! Atual: R$ " . number_format($meta->valor_atual, 2, ',', '.'),
                        'tipo' => 'limite',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }

            if ($meta->dias_restantes !== null && $meta->dias_restantes <= 7 && $meta->dias_restantes > 0) {
                $alertaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'meta')
                    ->where('data_alerta', '>=', Carbon::now()->subDays(7))
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Meta Proxima do Prazo',
                        'mensagem' => "A meta '{$meta->titulo}' vence em {$meta->dias_restantes} dias!",
                        'tipo' => 'meta',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }

            // Conquista: meta concluida (100%)
            if ($meta->progresso >= 100) {
                $conquistaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'conquista')
                    ->first();

                if (!$conquistaExistente) {
                    Alerta::create([
                        'titulo' => 'Meta Concluida!',
                        'mensagem' => "Voce concluiu a meta '{$meta->titulo}'!",
                        'tipo' => 'conquista',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }
        }

        // Conquista: grupo de parcelas totalmente quitado
        $gruposParcelados = Despesa::where('parcelado', true)
            ->whereNotNull('grupo_parcela_id')
            ->get()
            ->groupBy('grupo_parcela_id');

        foreach ($gruposParcelados as $grupoId => $parcelas) {
            $temParcelaFutura = $parcelas->contains(fn ($p) => $p->data && $p->data->gt($hoje));

            if ($temParcelaFutura) {
                continue;
            }

            $conquistaExistente = Alerta::where('referencia_tipo', 'despesa_grupo')
                ->where('referencia_id', $grupoId)
                ->where('tipo', 'conquista')
                ->first();

            if (!$conquistaExistente) {
                $primeira = $parcelas->first();
                Alerta::create([
                    'titulo' => 'Divida Quitada!',
                    'mensagem' => "Voce quitou todas as parcelas de '{$primeira->descricao}'!",
                    'tipo' => 'conquista',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'despesa_grupo',
                    'referencia_id' => $grupoId,
                ]);
            }
        }

        // Alertas de orcamento mensal por categoria ultrapassado
        $orcamentos = (new OrcamentoService())->progressoPorCategoria();

        foreach ($orcamentos as $item) {
            if ($item['status'] !== 'excedido') {
                continue;
            }

            $categoria = Categoria::where('nome', $item['categoria'])->first();

            if (!$categoria) {
                continue;
            }

            $alertaExistente = Alerta::where('referencia_tipo', 'categoria')
                ->where('referencia_id', $categoria->_id)
                ->where('tipo', 'limite')
                ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                ->first();

            if (!$alertaExistente) {
                Alerta::create([
                    'titulo' => 'Orcamento Ultrapassado',
                    'mensagem' => "A categoria '{$categoria->nome}' ultrapassou o orcamento mensal! Gasto: R$ "
                        . number_format($item['gasto'], 2, ',', '.') . ' de R$ ' . number_format($item['orcamento'], 2, ',', '.'),
                    'tipo' => 'limite',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'categoria',
                    'referencia_id' => $categoria->_id,
                ]);
            }
        }

        // Alerta informativo: assinaturas/recorrentes comprometendo a renda mensal
        $assinaturasService = new AssinaturasService();
        $totalRecorrentes = $assinaturasService->totalMensal();
        $rendaMensal = Receita::whereBetween('data', [$hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth()])->sum('valor');
        $percentualRecorrentes = AssinaturasService::percentualDaRenda($totalRecorrentes, $rendaMensal);

        if (AssinaturasService::comprometida($percentualRecorrentes)) {
            $alertaExistente = Alerta::where('referencia_tipo', 'assinaturas')
                ->where('tipo', 'info')
                ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                ->first();

            if (!$alertaExistente) {
                Alerta::create([
                    'titulo' => 'Assinaturas Comprometendo a Renda',
                    'mensagem' => "Suas despesas recorrentes somam R$ " . number_format($totalRecorrentes, 2, ',', '.')
                        . " ({$percentualRecorrentes}% da sua renda este mes). Vale revisar suas assinaturas.",
                    'tipo' => 'info',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'assinaturas',
                    'referencia_id' => null,
                ]);
            }
        }
    }
}
