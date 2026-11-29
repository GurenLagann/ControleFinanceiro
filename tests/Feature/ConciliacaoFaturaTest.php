<?php

namespace Tests\Feature;

use App\Models\Cartao;
use App\Models\Despesa;
use App\Models\Receita;
use App\Services\ConciliacaoFaturaService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ConciliacaoFaturaTest extends TestCase
{
    private Cartao $cartao;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cartao = Cartao::create(['nome' => 'Nubank', 'dia_fechamento' => 14, 'dia_vencimento' => 22]);
    }

    private function linhaFatura(string $descricao, float $valor, string $data, string $vencimento = '2026-09-22'): Despesa
    {
        return Despesa::create(['descricao' => $descricao, 'valor' => $valor, 'data' => Carbon::parse($data), 'cartao_id' => (string) $this->cartao->_id, 'fatura_vencimento' => Carbon::parse($vencimento), 'importacao_id' => 'csv:' . uniqid()]);
    }

    private function pagamento(string $data, float $valor): Despesa
    {
        return Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => $valor, 'data' => Carbon::parse($data), 'importacao_id' => 'nubank:' . uniqid()]);
    }

    /** @return array{0: Receita, 1: Despesa} */
    private function parPix(string $nome, float $valor, string $data): array
    {
        $id = 'nubank:' . uniqid();

        return [
            Receita::create(['descricao' => 'Valor adicionado na conta por cartão de crédito - Valor adicionado para Pix no Crédito', 'valor' => $valor, 'data' => Carbon::parse($data), 'importacao_id' => $id]),
            Despesa::create(['descricao' => "Transferência enviada pelo Pix - {$nome} - •••.111.222-•• - ITAÚ UNIBANCO S.A. (0341)", 'valor' => $valor, 'data' => Carbon::parse($data), 'importacao_id' => $id]),
        ];
    }

    private function transferencia($model): bool
    {
        return (bool) $model::todos()->find((string) $model->_id)->transferencia;
    }

    public function test_pagamento_da_fatura_importada_vira_transferencia(): void
    {
        $this->linhaFatura('Drogaria', 24.74, '2026-09-14');
        $pago = $this->pagamento('2026-08-25', 300.0);
        $anterior = $this->pagamento('2026-08-15', 6789.07);   // vence 22/08: fatura não importada

        $this->assertSame(['pagamentos' => 1, 'pix' => 0], (new ConciliacaoFaturaService())->conciliar());

        $this->assertTrue($this->transferencia($pago));
        $this->assertFalse($this->transferencia($anterior));
    }

    public function test_par_do_pix_no_credito_vira_transferencia(): void
    {
        [$entrada, $saida] = $this->parPix('JOAO DA SILVA', 150.0, '2026-08-21');
        $fatura = $this->linhaFatura('Pix no Crédito - JOAO DA SILVA', 160.31, '2026-08-22');

        $this->assertSame(['pagamentos' => 0, 'pix' => 1], (new ConciliacaoFaturaService())->conciliar());

        $this->assertTrue($this->transferencia($entrada));
        $this->assertTrue($this->transferencia($saida));
        $this->assertSame((string) $fatura->_id, Despesa::todos()->find((string) $saida->_id)->conciliado_com);
        $this->assertSame((string) $fatura->_id, Receita::todos()->find((string) $entrada->_id)->conciliado_com);
        $this->assertFalse($this->transferencia($fatura));
    }

    public function test_dois_pix_para_a_mesma_pessoa_casam_um_para_um(): void
    {
        [, $s1] = $this->parPix('MARIA SOUZA LIMA', 12.0, '2026-09-03');
        [, $s2] = $this->parPix('MARIA SOUZA LIMA', 22.0, '2026-09-04');
        $f1 = $this->linhaFatura('Pix no Crédito - MARIA SOUZA LIMA', 12.49, '2026-09-03');
        $f2 = $this->linhaFatura('Pix no Crédito - MARIA SOUZA LIMA', 22.87, '2026-09-04');

        $this->assertSame(2, (new ConciliacaoFaturaService())->conciliar()['pix']);

        $this->assertSame((string) $f1->_id, Despesa::todos()->find((string) $s1->_id)->conciliado_com);
        $this->assertSame((string) $f2->_id, Despesa::todos()->find((string) $s2->_id)->conciliado_com);
    }

    public function test_pix_fora_da_janela_nao_casa(): void
    {
        [$entrada, $saida] = $this->parPix('JOAO DA SILVA', 150.0, '2026-08-12');
        $this->linhaFatura('Pix no Crédito - JOAO DA SILVA', 160.31, '2026-08-22');

        $this->assertSame(0, (new ConciliacaoFaturaService())->conciliar()['pix']);
        $this->assertFalse($this->transferencia($saida));
    }

    public function test_pix_comum_sem_valor_adicionado_nao_casa(): void
    {
        $saida = Despesa::create(['descricao' => 'Transferência enviada pelo Pix - JOAO DA SILVA - ITAÚ', 'valor' => 150.0, 'data' => Carbon::parse('2026-08-21'), 'importacao_id' => 'nubank:sozinho']);
        $this->linhaFatura('Pix no Crédito - JOAO DA SILVA', 160.31, '2026-08-22');

        $this->assertSame(0, (new ConciliacaoFaturaService())->conciliar()['pix']);
        $this->assertFalse($this->transferencia($saida));
    }

    public function test_rodar_de_novo_nao_muda_nada(): void
    {
        $this->parPix('JOAO DA SILVA', 150.0, '2026-08-21');
        $this->linhaFatura('Pix no Crédito - JOAO DA SILVA', 160.31, '2026-08-22');
        $this->pagamento('2026-08-25', 300.0);

        (new ConciliacaoFaturaService())->conciliar();

        $this->assertSame(['pagamentos' => 0, 'pix' => 0], (new ConciliacaoFaturaService())->conciliar());
    }

    public function test_extrato_importado_depois_da_fatura_tambem_concilia(): void
    {
        $this->linhaFatura('Pix no Crédito - JOAO DA SILVA', 160.31, '2026-08-22');
        $extrato = "Data,Valor,Identificador,Descrição\n"
            . "21/08/2026,150.00,par-1,Valor adicionado na conta por cartão de crédito - Valor adicionado para Pix no Crédito\n"
            . "21/08/2026,-150.00,par-1,Transferência enviada pelo Pix - JOAO DA SILVA - •••.111.222-•• - ITAÚ\n"
            . "25/08/2026,-300.00,pag-1,Pagamento de fatura\n";

        $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('extrato.csv', $extrato)])->assertOk();
        $this->post('/importar/confirmar')->assertRedirect();

        $this->assertSame(0, Receita::count());
        $this->assertSame(1, Despesa::count());   // só a linha da fatura conta
        $this->assertSame(3, Despesa::todos()->count());
    }

    public function test_par_antigo_sem_identificador_casa_por_data_e_valor(): void
    {
        $entrada = Receita::create(['descricao' => 'Valor adicionado na conta por cartão de crédito - Valor adicionado para Pix no Crédito', 'valor' => 54.0, 'data' => Carbon::parse('2026-08-18')]);
        $outra = Receita::create(['descricao' => 'Valor adicionado na conta por cartão de crédito - Valor adicionado para Pix no Crédito', 'valor' => 20.0, 'data' => Carbon::parse('2026-08-18')]);
        $saida = Despesa::create(['descricao' => 'Transferência enviada pelo Pix - PEDRO ALVES COSTA - •••.333.444-•• - BCO SANTANDER', 'valor' => 54.0, 'data' => Carbon::parse('2026-08-18')]);
        $this->linhaFatura('Pix no Crédito - PEDRO ALVES COSTA', 58.05, '2026-08-22');

        $this->assertSame(1, (new ConciliacaoFaturaService())->conciliar()['pix']);

        $this->assertTrue($this->transferencia($entrada));
        $this->assertTrue($this->transferencia($saida));
        $this->assertFalse($this->transferencia($outra));
    }
}
