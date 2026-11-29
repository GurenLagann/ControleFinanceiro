<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Despesa;
use App\Models\Meta;
use App\Services\InsightsService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Cálculos com datas no fim do mês (dias 29–31) e dias restantes de metas.
 */
class DatasFimDeMesTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function recorrente(int $dia): Despesa
    {
        return Despesa::create([
            'descricao' => "Conta dia {$dia}",
            'valor' => 100.0,
            'data' => Carbon::today(),
            'categoria' => 'Moradia',
            'recorrente' => true,
            'ativo' => true,
            'dia_vencimento' => $dia,
        ]);
    }

    // ---------- #7 vencimento recorrente ----------

    public function test_vencimento_dia_31_em_mes_de_30_dias_cai_no_ultimo_dia(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 14, 0));
        $despesa = $this->recorrente(31);

        $this->artisan('financas:gerar-alertas')->assertSuccessful();

        $alerta = Alerta::where('referencia_id', $despesa->_id)->first();
        $this->assertNotNull($alerta);
        $this->assertStringContainsString('vence em 30/11', $alerta->mensagem);
    }

    public function test_vencimento_no_proprio_dia_gera_alerta_para_hoje(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 14, 0));
        $despesa = $this->recorrente(28);

        $this->artisan('financas:gerar-alertas')->assertSuccessful();

        $alerta = Alerta::where('referencia_id', $despesa->_id)->first();
        $this->assertNotNull($alerta, 'vencimento de hoje não pode ser empurrado para o mês seguinte');
        $this->assertStringContainsString('vence em 28/11', $alerta->mensagem);
    }

    public function test_vencimento_ja_passado_vai_para_o_mes_seguinte_sem_pular_fevereiro(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 2, 25, 10, 0));
        $despesa = $this->recorrente(5); // 05/02 já passou → próximo é 05/03, fora da janela de 7 dias

        $this->artisan('financas:gerar-alertas')->assertSuccessful();
        $this->assertNull(Alerta::where('referencia_id', $despesa->_id)->first());

        Carbon::setTestNow(Carbon::create(2027, 1, 31, 10, 0));
        $despesa31 = $this->recorrente(30); // 30/01 passou → próximo é 28/02, não 02/03
        $this->artisan('financas:gerar-alertas')->assertSuccessful();
        $this->assertNull(Alerta::where('referencia_id', $despesa31->_id)->first());

        Carbon::setTestNow(Carbon::create(2027, 2, 22, 10, 0));
        Alerta::truncate();
        $this->artisan('financas:gerar-alertas')->assertSuccessful();
        $alerta = Alerta::where('referencia_id', $despesa31->_id)->first();
        $this->assertNotNull($alerta);
        $this->assertStringContainsString('vence em 28/02', $alerta->mensagem);
    }

    // ---------- parcelas ----------

    public function test_parcelas_iniciadas_no_dia_31_nao_pulam_fevereiro(): void
    {
        $this->post('/despesas', [
            'descricao' => 'Geladeira',
            'valor' => 300.00,
            'data' => '2027-01-31',
            'categoria' => 'Casa',
            'parcelado' => '1',
            'total_parcelas' => 3,
        ])->assertSessionHas('success');

        $datas = Despesa::where('descricao', 'Geladeira')->orderBy('parcela_atual')->get()
            ->map(fn ($d) => $d->data->toDateString())->all();

        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], $datas);
    }

    // ---------- insights ----------

    public function test_insights_no_dia_31_nao_misturam_o_mes_atual_na_media_anterior(): void
    {
        foreach (['2026-12-15', '2027-01-15', '2027-02-15'] as $data) {
            Despesa::create(['descricao' => 'Mercado', 'valor' => 100.0, 'data' => Carbon::parse($data), 'categoria' => 'Mercado']);
        }
        Despesa::create(['descricao' => 'Mercado', 'valor' => 300.0, 'data' => Carbon::parse('2027-03-15'), 'categoria' => 'Mercado']);

        $insights = (new InsightsService())->gerar(3, 3, Carbon::create(2027, 3, 31, 12, 0));

        $this->assertNotEmpty($insights);
        $this->assertStringContainsString('200% a mais em Mercado', $insights[0]);
    }

    // ---------- #9 dias restantes das metas ----------

    private function meta(Carbon $fim): Meta
    {
        return new Meta(['titulo' => 'Viagem', 'valor_alvo' => 1000, 'valor_atual' => 0, 'data_fim' => $fim]);
    }

    public function test_meta_no_ultimo_dia_nao_esta_vencida(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 14, 0));
        $meta = $this->meta(Carbon::today());

        $this->assertSame(0, $meta->dias_restantes);
        $this->assertFalse($meta->vencida);
        $this->assertSame('urgente', $meta->status);
    }

    public function test_meta_com_prazo_no_dia_anterior_esta_vencida(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 14, 0));
        $meta = $this->meta(Carbon::yesterday());

        $this->assertSame(0, $meta->dias_restantes);
        $this->assertTrue($meta->vencida);
        $this->assertSame('vencida', $meta->status);
    }

    public function test_dias_restantes_e_um_inteiro(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 14, 0));

        $this->assertSame(1, $this->meta(Carbon::tomorrow())->dias_restantes);
        $this->assertSame(7, $this->meta(Carbon::today()->addDays(7))->dias_restantes);
        $this->assertSame('em_andamento', $this->meta(Carbon::today()->addDays(8))->status);
    }
}
