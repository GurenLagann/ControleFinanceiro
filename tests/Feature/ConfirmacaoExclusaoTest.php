<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Cartao;
use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Divida;
use App\Models\Meta;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Exclusões usam o modal de confirmação do app (com o item e a consequência),
 * não o confirm() nativo do navegador.
 */
class ConfirmacaoExclusaoTest extends TestCase
{
    private function semConfirmNativo($response): void
    {
        $response->assertOk();
        $response->assertDontSee('confirm(', false);
    }

    public function test_layout_tem_o_modal_de_confirmacao(): void
    {
        $this->get('/')->assertOk()->assertSee('id="modalConfirmar"', false);
    }

    public function test_dashboard_recorrentes_parcelas_e_recentes(): void
    {
        Receita::create(['descricao' => 'Aluguel recebido', 'valor' => 1500.0, 'data' => Carbon::today(), 'recorrente' => true, 'ativo' => true, 'dia_vencimento' => 5]);
        Despesa::create(['descricao' => 'Internet', 'valor' => 120.0, 'data' => Carbon::today(), 'recorrente' => true, 'ativo' => true, 'dia_vencimento' => 10]);
        for ($i = 1; $i <= 3; $i++) {
            Despesa::create(['descricao' => 'Geladeira', 'valor' => 100.0, 'valor_total' => 300.0, 'data' => Carbon::today()->addMonthsNoOverflow($i), 'parcelado' => true, 'parcela_atual' => $i, 'total_parcelas' => 3, 'grupo_parcela_id' => 'g1']);
        }

        $response = $this->get('/');

        $this->semConfirmNativo($response);
        $response->assertSee('data-confirm-item="Aluguel recebido · R$ 1.500,00"', false);
        $response->assertSee('data-confirm-item="Internet · R$ 120,00"', false);
        $response->assertSee('data-confirm-item="Geladeira · 3 parcelas · R$ 300,00"', false);
    }

    public function test_transacoes(): void
    {
        Despesa::create(['descricao' => 'Mercado', 'valor' => 45.9, 'data' => Carbon::create(2026, 11, 10)]);

        $response = $this->get('/transacoes');

        $this->semConfirmNativo($response);
        $response->assertSee('data-confirm-item="Mercado · R$ 45,90 · 10/11/2026"', false);
    }

    public function test_categorias_metas_alertas_cartoes_e_dividas(): void
    {
        Categoria::create(['nome' => 'Lazer', 'cor' => '#ff0000', 'icone' => 'tag', 'tipo' => 'despesa', 'ativo' => true]);
        Meta::create(['titulo' => 'Viagem', 'tipo' => 'economia', 'valor_alvo' => 5000, 'data_inicio' => Carbon::today(), 'data_fim' => Carbon::today()->addMonths(6), 'ativo' => true]);
        Alerta::create(['titulo' => 'Conta de luz', 'mensagem' => 'Vence amanhã', 'tipo' => 'vencimento', 'lido' => false, 'data_alerta' => Carbon::now()]);
        Cartao::create(['nome' => 'Nubank', 'limite' => 1000, 'dia_fechamento' => 1, 'dia_vencimento' => 8, 'ativo' => true]);
        Divida::create(['descricao' => 'Empréstimo', 'credor' => 'Banco', 'valor_total' => 2000, 'valor_pago' => 0, 'data_inicio' => Carbon::today(), 'data_vencimento' => Carbon::today()->addYear()]);

        $categorias = $this->get('/categorias');
        $this->semConfirmNativo($categorias);
        $categorias->assertSee('data-confirm-item="Lazer"', false);

        $metas = $this->get('/metas');
        $this->semConfirmNativo($metas);
        $metas->assertSee('data-confirm-item="Viagem"', false);

        $alertas = $this->get('/alertas');
        $this->semConfirmNativo($alertas);
        $alertas->assertSee('data-confirm-item="Conta de luz"', false);

        $cartoes = $this->get('/cartoes');
        $this->semConfirmNativo($cartoes);
        $cartoes->assertSee('data-confirm-item="Nubank"', false);

        $this->semConfirmNativo($this->get('/dividas'));
    }
}
