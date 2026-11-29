<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

class TransferenciasTest extends TestCase
{
    private function dados(): Despesa
    {
        Despesa::create(['descricao' => 'Mercado', 'valor' => 50.0, 'data' => Carbon::today(), 'categoria' => 'Alimentação']);

        return Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 1000.0, 'data' => Carbon::today(), 'transferencia' => true]);
    }

    public function test_lista_mostra_transferencia_com_etiqueta(): void
    {
        $this->dados();

        $this->get('/transacoes')->assertOk()
            ->assertSee('Pagamento de fatura')
            ->assertSee('badge-transferencia', false);
    }

    public function test_totais_do_topo_ignoram_transferencias(): void
    {
        $this->dados();

        $this->get('/transacoes')->assertOk()->assertViewHas('totalDespesasFiltrado', 50.0);
    }

    public function test_filtro_transferencias(): void
    {
        $this->dados();

        $this->get('/transacoes?tipo=transferencia')->assertOk()
            ->assertViewHas('transacoes', fn ($t) => collect($t->items())->pluck('descricao')->all() === ['Pagamento de fatura']);
    }

    public function test_modelo_recorrente_nao_aparece_na_lista(): void
    {
        Receita::create(['descricao' => 'Salario previsto', 'valor' => 500.0, 'data' => Carbon::today(), 'recorrente' => true, 'dia_vencimento' => 15]);

        $this->get('/transacoes')->assertOk()->assertDontSee('Salario previsto');
    }

    public function test_editar_marca_como_transferencia(): void
    {
        $despesa = Despesa::create(['descricao' => 'Pix para mim', 'valor' => 200.0, 'data' => Carbon::today(), 'categoria' => 'Outros']);

        $this->put(route('despesas.update', (string) $despesa->_id), [
            'descricao' => 'Pix para mim', 'valor' => 200, 'data' => Carbon::today()->toDateString(), 'transferencia' => '1',
        ])->assertRedirect();

        $salva = Despesa::todos()->find((string) $despesa->_id);
        $this->assertTrue($salva->transferencia);
        $this->assertNull($salva->categoria);
    }

    public function test_editar_sem_marcar_desfaz_transferencia(): void
    {
        $receita = Receita::create(['descricao' => 'Valor adicionado', 'valor' => 300.0, 'data' => Carbon::today(), 'transferencia' => true]);

        $this->put(route('receitas.update', (string) $receita->_id), [
            'descricao' => 'Valor adicionado', 'valor' => 300, 'data' => Carbon::today()->toDateString(), 'categoria' => 'Outros', 'transferencia' => '0',
        ])->assertRedirect();

        $this->assertFalse(Receita::todos()->find((string) $receita->_id)->transferencia);
    }

    public function test_formulario_sem_o_campo_mantem_a_transferencia(): void
    {
        // Ex.: modal de edição do dashboard, que não tem a caixa "Transferência".
        $despesa = Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 1000.0, 'data' => Carbon::today(), 'transferencia' => true]);

        $this->put(route('despesas.update', (string) $despesa->_id), [
            'descricao' => 'Pagamento de fatura nov', 'valor' => 1000, 'data' => Carbon::today()->toDateString(),
        ])->assertRedirect();

        $this->assertTrue(Despesa::todos()->find((string) $despesa->_id)->transferencia);
    }
}
