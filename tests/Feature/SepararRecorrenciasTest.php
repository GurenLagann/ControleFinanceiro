<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

class SepararRecorrenciasTest extends TestCase
{
    private function salario(): Receita
    {
        // valor como string, igual ao documento real no banco
        return Receita::create(['descricao' => 'Salario', 'valor' => '5000.00', 'data' => Carbon::create(2026, 8, 28), 'recorrente' => true, 'dia_vencimento' => 15, 'categoria' => 'Salário']);
    }

    public function test_cria_lancamento_real_a_partir_do_modelo(): void
    {
        $modelo = $this->salario();

        $this->artisan('financas:separar-recorrencias')->assertSuccessful();

        $this->assertSame(5000.0, (float) Receita::sum('valor'));
        $real = Receita::where('origem_recorrente_id', (string) $modelo->_id)->first();
        $this->assertNotNull($real);
        $this->assertSame('2026-08-28', $real->data->toDateString());
        $this->assertFalse($real->recorrente);
        $this->assertSame('Salario', $real->descricao);
        $this->assertSame('Salário', $real->categoria);
        $this->assertSame(1, Receita::query()->recorrentes()->count());
    }

    public function test_rodar_duas_vezes_nao_duplica(): void
    {
        $modelo = $this->salario();

        $this->artisan('financas:separar-recorrencias')->assertSuccessful();
        $this->artisan('financas:separar-recorrencias')->assertSuccessful();

        $this->assertSame(1, Receita::where('origem_recorrente_id', (string) $modelo->_id)->count());
    }

    public function test_saida_informa_quantos_foram_criados(): void
    {
        $this->salario();
        Despesa::create(['descricao' => 'Internet', 'valor' => 120.0, 'data' => Carbon::create(2026, 8, 10), 'recorrente' => true, 'dia_vencimento' => 10]);

        $this->artisan('financas:separar-recorrencias')->expectsOutputToContain('2 lançamento(s) criado(s)');
    }

    public function test_recorrencia_pausada_tambem_preserva_historico(): void
    {
        $modelo = Despesa::create(['descricao' => 'Academia', 'valor' => 90.0, 'data' => Carbon::create(2026, 6, 5), 'recorrente' => true, 'ativo' => false, 'dia_vencimento' => 5]);

        $this->artisan('financas:separar-recorrencias')->assertSuccessful();

        $this->assertSame(1, Despesa::where('origem_recorrente_id', (string) $modelo->_id)->count());
    }
}
