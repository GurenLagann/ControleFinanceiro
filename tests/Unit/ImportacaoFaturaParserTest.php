<?php

namespace Tests\Unit;

use App\Services\ImportacaoCsvService;
use PHPUnit\Framework\TestCase;

class ImportacaoFaturaParserTest extends TestCase
{
    public function test_compra_vira_despesa_positiva(): void
    {
        $linha = ImportacaoCsvService::parsearLinhaFatura('2026-09-14,Drogaria Sao Paulo,"24,74"');

        $this->assertSame('2026-09-14', $linha['data']->toDateString());
        $this->assertSame('despesa', $linha['tipo']);
        $this->assertSame('Drogaria Sao Paulo', $linha['descricao']);
        $this->assertSame(24.74, $linha['valor']);
        $this->assertNull($linha['categoria']);
    }

    public function test_milhar_e_estorno_com_sinal_separado(): void
    {
        $estorno = ImportacaoCsvService::parsearLinhaFatura('2026-09-01,"Estorno de ""Shopee*Emaxe"" (Shopee)","- 63,36"');
        $this->assertSame('despesa', $estorno['tipo']);
        $this->assertSame(-63.36, $estorno['valor']);
        $this->assertSame('Estorno de "Shopee*Emaxe" (Shopee)', $estorno['descricao']);

        $grande = ImportacaoCsvService::parsearLinhaFatura('2026-08-15,Nasacomerciode - Parcela 10/12,"1.567,50"');
        $this->assertSame(1567.5, $grande['valor']);
    }

    public function test_pagamento_recebido_e_ignorado(): void
    {
        $this->assertFalse(ImportacaoCsvService::parsearLinhaFatura('2026-08-15,Pagamento recebido,"- 6.789,07"'));
    }

    public function test_linha_invalida_e_erro(): void
    {
        $this->assertNull(ImportacaoCsvService::parsearLinhaFatura('15/08/2026,Algo,"10,00"'));
        $this->assertNull(ImportacaoCsvService::parsearLinhaFatura('2026-08-15,Algo,abc'));
        $this->assertNull(ImportacaoCsvService::parsearLinhaFatura('2026-08-15,,"10,00"'));
    }

    public function test_arquivo_de_fatura_e_detectado(): void
    {
        $csv = "date,title,amount\n"
            . "2026-09-14,Drogaria Sao Paulo,\"24,74\"\n"
            . "2026-08-15,Pagamento recebido,\"- 6.789,07\"\n"
            . "2026-08-15,Vetnasa - Parcela 3/5,\"105,60\"\n"
            . "lixo\n";

        $r = ImportacaoCsvService::parsear($csv);

        $this->assertSame('fatura', $r['formato']);
        $this->assertCount(2, $r['linhas']);
        $this->assertSame(1, $r['ignoradas']);
        $this->assertSame(1, $r['erros']);
        $this->assertStringStartsWith('csv:', $r['linhas'][0]['identificador']);
    }

    public function test_outros_formatos_informam_o_formato(): void
    {
        $this->assertSame('sistema', ImportacaoCsvService::parsear("Data;Tipo;Descricao;Valor;Categoria\n")['formato']);
        $this->assertSame('nubank', ImportacaoCsvService::parsear("Data,Valor,Identificador,Descrição\n")['formato']);
    }
}
