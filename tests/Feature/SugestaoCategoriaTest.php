<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use App\Services\SugestaoCategoriaService;
use Carbon\Carbon;
use Tests\TestCase;

class SugestaoCategoriaTest extends TestCase
{
    public function test_sugere_a_categoria_mais_recente_da_mesma_contraparte(): void
    {
        Despesa::create(['descricao' => 'Transferência enviada pelo Pix - Fulano de Tal - •••.111', 'valor' => 10.0, 'data' => Carbon::create(2026, 5, 1), 'categoria' => 'Lazer']);
        Despesa::create(['descricao' => 'Transferência enviada pelo Pix - Fulano de Tal - •••.111 - outro banco', 'valor' => 20.0, 'data' => Carbon::create(2026, 7, 1), 'categoria' => 'Casa']);

        $nova = 'Transferência enviada pelo Pix - FULANO DE TAL - •••.111';
        $this->assertSame([$nova => 'Casa'], (new SugestaoCategoriaService())->sugerir([$nova]));
    }

    public function test_sugere_transferencia_quando_ja_foi_marcada(): void
    {
        Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 900.0, 'data' => Carbon::create(2026, 7, 10), 'transferencia' => true]);

        $this->assertSame(['Pagamento de fatura' => '__transferencia__'], (new SugestaoCategoriaService())->sugerir(['Pagamento de fatura']));
    }

    public function test_receita_tambem_ensina(): void
    {
        Receita::create(['descricao' => 'Transferência recebida pelo Pix - EMPRESA EXEMPLO - 11.222.333/0001-81', 'valor' => 5000.0, 'data' => Carbon::create(2026, 7, 15), 'categoria' => 'Salário']);

        $d = 'Transferência recebida pelo Pix - EMPRESA EXEMPLO - 11.222.333/0001-81 - X';
        $this->assertSame([$d => 'Salário'], (new SugestaoCategoriaService())->sugerir([$d]));
    }

    public function test_sem_historico_ou_sem_categoria_nao_sugere(): void
    {
        Despesa::create(['descricao' => 'Mercado', 'valor' => 50.0, 'data' => Carbon::create(2026, 7, 1)]);

        $this->assertSame([], (new SugestaoCategoriaService())->sugerir(['Mercado', 'Farmácia']));
    }

    public function test_modelo_recorrente_nao_ensina(): void
    {
        Receita::create(['descricao' => 'Salario', 'valor' => 500.0, 'data' => Carbon::create(2026, 7, 1), 'recorrente' => true, 'categoria' => 'Salário']);

        $this->assertSame([], (new SugestaoCategoriaService())->sugerir(['Salario']));
    }

    public function test_pix_no_credito_da_fatura_usa_a_mesma_chave_do_pix_do_extrato(): void
    {
        $extrato = 'Transferência enviada pelo Pix - JOAO DA SILVA - •••.111.222-•• - ITAÚ UNIBANCO S.A. (0341)';

        $this->assertSame('pix:joao da silva', SugestaoCategoriaService::chave('Pix no Crédito - JOAO DA SILVA'));
        $this->assertSame(SugestaoCategoriaService::chave($extrato), SugestaoCategoriaService::chave('Pix no Crédito - JOAO DA SILVA'));
    }
}
