<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Retrato dos números calculados pelo dashboard. Gerado com o código anterior à
 * refatoração do #11 (soma em uma passada): qualquer diferença é regressão.
 * Para regravar de propósito: RECRIAR_RETRATO=1 php artisan test --filter=DashboardNumerosTest
 */
class DashboardNumerosTest extends TestCase
{
    private const RETRATO = __DIR__ . '/fixtures/dashboard-numeros.json';

    private const CHAVES = [
        'totalReceitas', 'totalDespesas', 'saldo', 'totalDespesasMesAtual', 'totalReceitasMesAtual', 'saldoMesAtual',
        'previsaoReceitas', 'previsaoDespesas', 'previsaoSaldo', 'receitasPorCategoria', 'despesasPorCategoria',
        'evolucaoDias', 'evolucaoReceitas', 'evolucaoDespesas', 'projecaoMeses', 'projecaoReceitasMensal',
        'projecaoDespesasMensal', 'projecaoSaldoMensal', 'despesasPorMes', 'comparativoMesAtual',
        'comparativoMesAnterior', 'comparativoLabels', 'gastosPorDiaSemana', 'streakDias',
    ];

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cenario(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 15));
        $hoje = Carbon::today();

        // dias recentes (evolução 14 dias, streak), meses anteriores, dia da semana variado
        foreach ([0, 1, 2, 5, 9, 13, 14, 20, 35, 70] as $i => $dias) {
            Despesa::create(['descricao' => "D{$i}", 'valor' => 10.5 + $i, 'data' => $hoje->copy()->subDays($dias), 'categoria' => $i % 3 ? 'Casa' : null]);
            if ($i % 2 === 0) {
                Receita::create(['descricao' => "R{$i}", 'valor' => 100 + $i, 'data' => $hoje->copy()->subDays($dias), 'categoria' => $i % 4 ? 'Freela' : '']);
            }
        }
        // parcela no próximo mês, transferência (fora), recorrências (previsão)
        Despesa::create(['descricao' => 'Parcela 2/3', 'valor' => 33.0, 'data' => $hoje->copy()->addMonthNoOverflow(), 'parcelado' => true, 'grupo_parcela_id' => 'g1', 'parcela_atual' => 2, 'total_parcelas' => 3]);
        Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 999.0, 'data' => $hoje, 'transferencia' => true]);
        Receita::create(['descricao' => 'Salário', 'valor' => 5000.0, 'data' => $hoje->copy()->subMonths(3), 'recorrente' => true, 'dia_vencimento' => 5]);
        Despesa::create(['descricao' => 'Internet', 'valor' => 120.0, 'data' => $hoje->copy()->subMonths(3), 'recorrente' => true, 'dia_vencimento' => 10]);
    }

    public function test_numeros_do_dashboard_nao_mudam(): void
    {
        $this->cenario();

        $dados = $this->get('/')->assertOk()->viewData(...);
        $atual = [];
        foreach (self::CHAVES as $chave) {
            $atual[$chave] = $dados($chave);
        }
        $atual = json_decode(json_encode($atual), true);

        if (getenv('RECRIAR_RETRATO') || !file_exists(self::RETRATO)) {
            @mkdir(dirname(self::RETRATO));
            file_put_contents(self::RETRATO, json_encode($atual, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->markTestIncomplete('Retrato gravado; rode de novo.');
        }

        $esperado = json_decode(file_get_contents(self::RETRATO), true);
        foreach (self::CHAVES as $chave) {
            $this->assertEqualsWithDelta($esperado[$chave], $atual[$chave], 0.0001, "Mudou: {$chave}");
        }
    }
}
