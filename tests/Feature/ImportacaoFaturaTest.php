<?php

namespace Tests\Feature;

use App\Models\Cartao;
use App\Models\Despesa;
use App\Services\FaturaService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportacaoFaturaTest extends TestCase
{
    private function fatura(string $extra = ''): string
    {
        return "date,title,amount\n"
            . "2026-09-14,Drogaria Sao Paulo,\"24,74\"\n"
            . "2026-09-01,\"Estorno de \"\"Shopee\"\"\",\"- 63,36\"\n"
            . "2026-08-15,Pagamento recebido,\"- 6.789,07\"\n"
            . "2026-08-15,Vetnasa - Parcela 3/5,\"105,60\"\n"
            . $extra;
    }

    private function cartao(string $nome = 'Nubank'): Cartao
    {
        return Cartao::create(['nome' => $nome, 'dia_fechamento' => 14, 'dia_vencimento' => 22, 'limite' => 5000.0]);
    }

    private function enviar(string $csv, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('Nubank_2026-09-22.csv', $csv)] + $extra);
    }

    public function test_vencimento_do_ciclo(): void
    {
        $cartao = $this->cartao();

        $this->assertSame('2026-09-22', FaturaService::vencimentoDaFatura($cartao, Carbon::create(2026, 9, 14))->toDateString());
        $this->assertSame('2026-09-22', FaturaService::vencimentoDaFatura($cartao, Carbon::create(2026, 8, 15))->toDateString());
        $this->assertSame('2026-10-22', FaturaService::vencimentoDaFatura($cartao, Carbon::create(2026, 9, 15))->toDateString());
    }

    public function test_fatura_sem_cartao_com_varios_cartoes_pede_o_cartao(): void
    {
        $this->cartao();
        $this->cartao('Inter');

        $this->enviar($this->fatura())->assertRedirect(route('importacao.index'))->assertSessionHas('error');
        $this->assertNull(session('importacao.linhas'));
    }

    public function test_fatura_sem_nenhum_cartao_cadastrado(): void
    {
        $this->enviar($this->fatura())->assertRedirect(route('importacao.index'))->assertSessionHas('error');
    }

    public function test_um_unico_cartao_e_usado_e_previa_mostra_vencimento(): void
    {
        $this->cartao();

        $this->enviar($this->fatura())->assertOk()
            ->assertSee('Fatura Nubank')
            ->assertSee('vence 22/09/2026')
            ->assertSee('1 pagamento da fatura ignorado')
            ->assertDontSee('fora do ciclo');
    }

    public function test_linha_fora_do_ciclo_gera_aviso(): void
    {
        $this->cartao();

        $this->enviar($this->fatura("2026-08-10,Compra antiga,\"10,00\"\n"))->assertOk()->assertSee('1 linha(s) fora do ciclo');
    }

    public function test_confirmar_grava_no_cartao_e_bate_com_a_fatura(): void
    {
        $cartao = $this->cartao();
        $this->cartao('Inter');

        $this->enviar($this->fatura(), ['cartao_id' => (string) $cartao->_id])->assertOk();
        $this->post('/importar/confirmar')->assertRedirect(route('financas.index'));

        $despesas = Despesa::where('cartao_id', (string) $cartao->_id)->get();
        $this->assertCount(3, $despesas);
        $this->assertTrue($despesas->every(fn ($d) => $d->fatura_vencimento->toDateString() === '2026-09-22'));
        $this->assertSame(-63.36, $despesas->firstWhere('descricao', 'Estorno de "Shopee"')->valor);
        $this->assertEqualsWithDelta(66.98, (new FaturaService())->faturaAtual($cartao, Carbon::create(2026, 9, 10))['total'], 0.001);
    }

    public function test_reimportar_a_mesma_fatura_nao_duplica(): void
    {
        $this->cartao();
        $this->enviar($this->fatura());
        $this->post('/importar/confirmar');

        $this->enviar($this->fatura())->assertOk()->assertSee('3 já importada(s) antes');
        $this->post('/importar/confirmar');

        $this->assertSame(3, Despesa::count());
    }

    public function test_extrato_continua_sem_cartao(): void
    {
        $this->cartao();
        $csv = "Data,Valor,Identificador,Descrição\n10/08/2026,-20.00,abc-1,Compra no débito\n";

        $this->enviar($csv)->assertOk()->assertDontSee('Fatura Nubank');
        $this->post('/importar/confirmar');

        $this->assertNull(Despesa::first()->cartao_id);
        $this->assertNull(Despesa::first()->fatura_vencimento);
    }
}
