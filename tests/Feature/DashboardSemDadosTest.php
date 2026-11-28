<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use App\Services\InsightsService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Gráficos e insights do dashboard não podem sugerir informações que não existem.
 */
class DashboardSemDadosTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------- gráficos ----------

    public function test_mes_sem_lancamentos_mostra_estado_vazio_em_vez_da_rosca(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 12, 0));
        // Só há dados de meses antigos.
        Receita::create(['descricao' => 'Salario', 'valor' => 3000.0, 'data' => Carbon::create(2026, 8, 5)]);
        Despesa::create(['descricao' => 'Mercado', 'valor' => 500.0, 'data' => Carbon::create(2026, 8, 6)]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Sem lançamentos neste mês');
        $response->assertDontSee('id="chartPizza"', false);
        $response->assertSee('Sem movimentações nos últimos 14 dias');
        $response->assertDontSee('id="chartEvolucao"', false);
    }

    public function test_rosca_usa_totais_do_mes_atual(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 12, 0));
        Receita::create(['descricao' => 'Antiga', 'valor' => 9000.0, 'data' => Carbon::create(2026, 8, 5)]);
        Receita::create(['descricao' => 'Salario', 'valor' => 3000.0, 'data' => Carbon::create(2026, 11, 5)]);
        Despesa::create(['descricao' => 'Mercado', 'valor' => 1000.0, 'data' => Carbon::create(2026, 11, 20)]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('id="chartPizza"', false);
        $response->assertSee('const totalReceitasMes = 3000;', false);
        $response->assertSee('const totalDespesasMes = 1000;', false);
        $response->assertSee('id="chartEvolucao"', false);
    }

    // ---------- insights ----------

    public function test_categoria_sem_gasto_no_mes_atual_nao_gera_insight_de_reducao(): void
    {
        $this->assertNull(InsightsService::gerarInsight('Mercado', 0.0, 300.0));
    }

    public function test_insight_de_sem_categoria_tem_texto_legivel(): void
    {
        $insight = InsightsService::gerarInsight('Sem categoria', 300.0, 100.0);

        $this->assertStringContainsString('em lançamentos sem categoria', $insight['texto']);
        $this->assertStringNotContainsString('em Sem categoria', $insight['texto']);
    }

    public function test_insight_compara_com_o_mesmo_periodo_dos_meses_anteriores(): void
    {
        // Dia 10: no mês anterior, até o dia 10 gastou R$ 100 (o grosso, R$ 900, veio no dia 25).
        Despesa::create(['descricao' => 'A', 'valor' => 100.0, 'data' => Carbon::create(2027, 2, 5), 'categoria' => 'Mercado']);
        Despesa::create(['descricao' => 'B', 'valor' => 900.0, 'data' => Carbon::create(2027, 2, 25), 'categoria' => 'Mercado']);
        Despesa::create(['descricao' => 'C', 'valor' => 100.0, 'data' => Carbon::create(2027, 3, 5), 'categoria' => 'Mercado']);

        $insights = (new InsightsService())->gerar(3, 1, Carbon::create(2027, 3, 10, 12, 0));

        // Mesmo ritmo do período equivalente → nada a dizer (antes: "90% a menos").
        $this->assertSame([], $insights);
    }
}
