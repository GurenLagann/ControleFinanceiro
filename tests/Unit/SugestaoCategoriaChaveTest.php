<?php

namespace Tests\Unit;

use App\Services\SugestaoCategoriaService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SugestaoCategoriaChaveTest extends TestCase
{
    #[DataProvider('descricoes')]
    public function test_chave(string $descricao, string $esperada): void
    {
        $this->assertSame($esperada, SugestaoCategoriaService::chave($descricao));
    }

    public static function descricoes(): array
    {
        return [
            'pix enviado' => ['Transferência enviada pelo Pix - Maria Souza Lima - •••.555.666-•• - BCO BRADESCO S.A. (0237) Agência: 0001 Conta: 123456-7', 'pix:maria souza lima'],
            'pix recebido maiúsculas' => ['Transferência recebida pelo Pix - EMPRESA EXEMPLO - 11.222.333/0001-81 - BANCO X', 'pix:empresa exemplo'],
            'transferência recebida' => ['Transferência Recebida - Carlos Pereira Rocha - •••.777.888-•• - NU PAGAMENTOS', 'pix:carlos pereira rocha'],
            'nome com acento' => ['Transferência enviada pelo Pix - Nélson Exemplo do Teste - •••.87', 'pix:nélson exemplo do teste'],
            'compra nupay' => ['Compra no débito via NuPay - Uber', 'compra no débito via nupay - uber'],
            'compra com cnpj' => ['Compra no débito - 22.488.656 CYBELY CYK', 'compra no débito - cybely cyk'],
            'fatura com data' => ['Pagamento de fatura 12/2026', 'pagamento de fatura'],
            'pix sem contraparte' => ['Transferência enviada pelo Pix por aproximação', 'transferência enviada pelo pix por aproximação'],
            'espaços extras' => ['  Salario   ', 'salario'],
        ];
    }
}
