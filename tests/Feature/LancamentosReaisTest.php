<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use App\Services\BackupService;
use App\Services\ImportacaoCsvService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Por padrão, consultas de receitas/despesas só veem lançamentos reais:
 * modelos de recorrência (previsão) e transferências ficam de fora.
 */
class LancamentosReaisTest extends TestCase
{
    private function tresReceitas(): void
    {
        Receita::create(['descricao' => 'Freela', 'valor' => 100.0, 'data' => Carbon::today()]);
        Receita::create(['descricao' => 'Salario', 'valor' => 500.0, 'data' => Carbon::today(), 'recorrente' => true, 'dia_vencimento' => 15]);
        Receita::create(['descricao' => 'Valor adicionado por cartão', 'valor' => 300.0, 'data' => Carbon::today(), 'transferencia' => true]);
    }

    public function test_modelo_recorrente_e_transferencia_nao_entram_nos_totais(): void
    {
        $this->tresReceitas();

        $this->assertSame(100.0, (float) Receita::sum('valor'));
        $this->assertSame(1, Receita::recorrentes()->count());
        $this->assertSame(2, Receita::comTransferencias()->count());
        $this->assertSame(3, Receita::todos()->count());
    }

    public function test_recorrente_pode_ser_pausada_editada_e_excluida(): void
    {
        $despesa = Despesa::create(['descricao' => 'Internet', 'valor' => 120.0, 'data' => Carbon::today(), 'recorrente' => true, 'dia_vencimento' => 10]);
        $id = (string) $despesa->_id;

        $this->patch(route('despesas.toggle', $id))->assertRedirect();
        $this->assertFalse(Despesa::todos()->find($id)->ativo);

        $this->put(route('despesas.update', $id), ['descricao' => 'Internet fibra', 'valor' => 130, 'data' => Carbon::today()->toDateString()])
            ->assertRedirect();
        $this->assertSame('Internet fibra', Despesa::todos()->find($id)->descricao);

        $this->delete(route('despesas.destroy', $id))->assertRedirect();
        $this->assertNull(Despesa::todos()->find($id));
    }

    public function test_receita_recorrente_pode_ser_pausada_e_excluida(): void
    {
        $receita = Receita::create(['descricao' => 'Salario', 'valor' => 500.0, 'data' => Carbon::today(), 'recorrente' => true, 'dia_vencimento' => 15]);
        $id = (string) $receita->_id;

        $this->patch(route('receitas.toggle', $id))->assertRedirect();
        $this->delete(route('receitas.destroy', $id))->assertRedirect();
        $this->assertNull(Receita::todos()->find($id));
    }

    public function test_dashboard_previsao_usa_recorrentes(): void
    {
        Receita::create(['descricao' => 'Salario', 'valor' => 500.0, 'data' => Carbon::today()->subMonths(3), 'recorrente' => true, 'dia_vencimento' => 15]);

        $this->get('/')->assertOk()->assertViewHas('previsaoReceitas', 500.0);
    }

    public function test_reimportar_linha_marcada_como_transferencia_continua_duplicada(): void
    {
        Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 1200.0, 'data' => Carbon::today(), 'importacao_id' => 'csv:x', 'transferencia' => true]);

        $linhas = ImportacaoCsvService::marcarDuplicadas([[
            'data' => Carbon::today(), 'tipo' => 'despesa', 'descricao' => 'Pagamento de fatura',
            'valor' => 1200.0, 'categoria' => null, 'identificador' => 'csv:x',
        ]]);

        $this->assertTrue($linhas[0]['duplicada']);
    }

    public function test_backup_inclui_recorrentes_e_transferencias(): void
    {
        $this->tresReceitas();

        $this->assertCount(3, BackupService::export()['dados']['receitas']);
    }

    public function test_alerta_de_vencimento_usa_despesas_recorrentes(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10));
        Despesa::create(['descricao' => 'Aluguel', 'valor' => 1500.0, 'data' => Carbon::create(2026, 1, 1), 'recorrente' => true, 'dia_vencimento' => 30]);

        $despesa = Despesa::todos()->where('descricao', 'Aluguel')->first();

        $this->artisan('financas:gerar-alertas')->assertSuccessful();
        $this->assertTrue(\App\Models\Alerta::where('referencia_id', $despesa->_id)->exists());
        Carbon::setTestNow();
    }
}
