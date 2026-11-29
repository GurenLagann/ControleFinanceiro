<?php

namespace Tests\Feature;

use App\Models\Cartao;
use App\Models\Divida;
use App\Models\Receita;
use Tests\TestCase;

class NormalizarNumerosTest extends TestCase
{
    private function colecao(string $nome)
    {
        return app('db')->connection('mongodb')->getDatabase()->selectCollection($nome);
    }

    public function test_converte_textos_numericos_existentes(): void
    {
        // como estão no banco real: gravados por formulários antes da correção
        $this->colecao('receitas')->insertOne(['descricao' => 'Salario', 'valor' => '5000.00', 'dia_vencimento' => '15', 'recorrente' => true, 'ativo' => true]);
        $this->colecao('dividas')->insertOne(['descricao' => 'Imprestimo', 'valor_total' => '4000.00', 'pagamentos' => []]);
        $this->colecao('cartaos')->insertOne(['nome' => 'Nubank', 'limite' => '6700.00', 'dia_fechamento' => '1', 'dia_vencimento' => '8', 'ativo' => true]);

        $this->artisan('financas:normalizar-numeros')
            ->expectsOutputToContain('3 registro(s) corrigido(s)')
            ->assertSuccessful();

        $r = $this->colecao('receitas')->findOne(['descricao' => 'Salario']);
        $d = $this->colecao('dividas')->findOne(['descricao' => 'Imprestimo']);
        $c = $this->colecao('cartaos')->findOne(['nome' => 'Nubank']);
        $this->assertIsFloat($r['valor']);
        $this->assertIsInt($r['dia_vencimento']);
        $this->assertIsFloat($d['valor_total']);
        $this->assertIsFloat($c['limite']);
        $this->assertIsInt($c['dia_fechamento']);
        $this->assertSame(5000.0, (float) Receita::todos()->sum('valor'));
    }

    public function test_rodar_de_novo_nao_altera_nada(): void
    {
        $this->colecao('cartaos')->insertOne(['nome' => 'Nubank', 'limite' => '6700.00', 'dia_fechamento' => '1', 'dia_vencimento' => '8', 'ativo' => true]);

        $this->artisan('financas:normalizar-numeros')->assertSuccessful();
        $this->artisan('financas:normalizar-numeros')->expectsOutputToContain('0 registro(s) corrigido(s)')->assertSuccessful();
    }
}
