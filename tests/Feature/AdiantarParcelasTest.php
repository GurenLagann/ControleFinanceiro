<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Despesa;
use Carbon\Carbon;

class AdiantarParcelasTest extends TestCase
{
    private function criarParcelas(string $grupo, int $total = 3): void
    {
        for ($i = 1; $i <= $total; $i++) {
            Despesa::create([
                'descricao' => 'Notebook',
                'valor' => 100.0,
                'data' => Carbon::today()->addMonthsNoOverflow($i),
                'categoria' => 'Eletronicos',
                'parcelado' => true,
                'parcela_atual' => $i,
                'total_parcelas' => $total,
                'valor_total' => 100.0 * $total,
                'grupo_parcela_id' => $grupo,
            ]);
        }
    }

    public function test_adiantar_guarda_vencimento_original_e_lanca_no_mes_atual(): void
    {
        $this->criarParcelas('grupo-1');
        $vencimentoOriginal = Carbon::today()->addMonthsNoOverflow(1)->toDateString();

        $response = $this->post('/despesas/grupo/grupo-1/adiantar', ['quantidade' => 1]);
        $response->assertRedirect(route('financas.index'));

        $adiantada = Despesa::where('grupo_parcela_id', 'grupo-1')->where('parcela_atual', 1)->first();
        $this->assertTrue($adiantada->data->isToday());
        $this->assertNotNull($adiantada->data_vencimento_original);
        $this->assertSame($vencimentoOriginal, $adiantada->data_vencimento_original->toDateString());
        $this->assertNotNull($adiantada->adiantada_em);

        // As outras parcelas continuam intactas
        $outra = Despesa::where('grupo_parcela_id', 'grupo-1')->where('parcela_atual', 2)->first();
        $this->assertNull($outra->data_vencimento_original);
        $this->assertNull($outra->adiantada_em);
    }

    public function test_pagina_transacoes_mostra_parcela_adiantada(): void
    {
        $this->criarParcelas('grupo-2', 2);
        $this->post('/despesas/grupo/grupo-2/adiantar', ['quantidade' => 1]);

        $vencimento = Carbon::today()->addMonthsNoOverflow(1)->format('d/m/Y');
        $this->get('/transacoes')
            ->assertOk()
            ->assertSee('Adiantada')
            ->assertSee($vencimento);
    }
}
