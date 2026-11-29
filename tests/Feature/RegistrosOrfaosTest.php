<?php

namespace Tests\Feature;

use App\Models\Cartao;
use App\Models\Despesa;
use App\Models\Divida;
use Carbon\Carbon;
use Tests\TestCase;

/** #8 e #58: excluir algo não pode deixar despesas apontando para o que sumiu. */
class RegistrosOrfaosTest extends TestCase
{
    private function cartao(): Cartao
    {
        return Cartao::create(['nome' => 'Nubank', 'dia_fechamento' => 14, 'dia_vencimento' => 22]);
    }

    public function test_cartao_com_compras_nao_pode_ser_excluido(): void
    {
        $cartao = $this->cartao();
        Despesa::create(['descricao' => 'Livro', 'valor' => 50.0, 'data' => Carbon::today(), 'cartao_id' => (string) $cartao->_id]);

        $this->delete("/cartoes/{$cartao->_id}")->assertRedirect(route('cartoes.index'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 compra') && str_contains($m, 'Desative'));

        $this->assertNotNull(Cartao::find((string) $cartao->_id));
    }

    public function test_compra_marcada_como_transferencia_tambem_bloqueia(): void
    {
        $cartao = $this->cartao();
        Despesa::create(['descricao' => 'Estorno', 'valor' => 10.0, 'data' => Carbon::today(), 'cartao_id' => (string) $cartao->_id, 'transferencia' => true]);

        $this->delete("/cartoes/{$cartao->_id}")->assertSessionHas('error');

        $this->assertNotNull(Cartao::find((string) $cartao->_id));
    }

    public function test_cartao_sem_compras_pode_ser_excluido(): void
    {
        $cartao = $this->cartao();

        $this->delete("/cartoes/{$cartao->_id}")->assertSessionHas('success');

        $this->assertNull(Cartao::find((string) $cartao->_id));
    }

    private function dividaComPagamento(): array
    {
        $divida = Divida::create(['descricao' => 'Empréstimo', 'valor_total' => 1000.0, 'status' => 'ativa']);
        $this->post("/dividas/{$divida->_id}/pagamentos", ['valor' => '200', 'data' => '2026-11-10'])->assertRedirect();
        $divida = Divida::find((string) $divida->_id);
        $despesa = Despesa::find($divida->pagamentos[0]['despesa_id']);
        $despesa->update(['transferencia' => true]);   // usuário marcou como transferência

        return [$divida, $despesa];
    }

    public function test_excluir_divida_apaga_despesa_de_pagamento_marcada_como_transferencia(): void
    {
        [$divida, $despesa] = $this->dividaComPagamento();

        $this->delete("/dividas/{$divida->_id}")->assertRedirect();

        $this->assertNull(Despesa::todos()->find((string) $despesa->_id));
    }

    public function test_excluir_pagamento_apaga_despesa_marcada_como_transferencia(): void
    {
        [$divida, $despesa] = $this->dividaComPagamento();

        $this->delete("/dividas/{$divida->_id}/pagamentos/{$divida->pagamentos[0]['id']}")->assertRedirect();

        $this->assertNull(Despesa::todos()->find((string) $despesa->_id));
    }

    private function grupo(): void
    {
        foreach ([1, 2, 3] as $n) {
            Despesa::create(['descricao' => "TV {$n}/3", 'valor' => 100.0, 'data' => Carbon::today()->addMonthsNoOverflow($n), 'parcelado' => true, 'grupo_parcela_id' => 'g1', 'parcela_atual' => $n, 'total_parcelas' => 3, 'transferencia' => $n === 2]);
        }
    }

    public function test_excluir_grupo_de_parcelas_inclui_as_marcadas_como_transferencia(): void
    {
        $this->grupo();

        $this->delete('/despesas/grupo/g1')->assertSessionHas('success', '3 parcelas removidas com sucesso!');

        $this->assertSame(0, Despesa::todos()->where('grupo_parcela_id', 'g1')->count());
    }

    public function test_adiantar_parcelas_segue_a_ordem_do_grupo_inteiro(): void
    {
        $this->grupo();

        $this->post('/despesas/grupo/g1/adiantar', ['quantidade' => 2])->assertSessionHas('success');

        $adiantadas = Despesa::todos()->where('grupo_parcela_id', 'g1')->whereNotNull('adiantada_em')->get()->pluck('parcela_atual')->sort()->values()->all();
        $this->assertSame([1, 2], $adiantadas);
    }
}
