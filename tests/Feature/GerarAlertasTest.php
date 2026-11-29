<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Despesa;
use App\Models\Meta;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/** #5: alertas automáticos saem de um comando agendado, não do carregamento da página. */
class GerarAlertasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 7));
        Despesa::create(['descricao' => 'Internet', 'valor' => 120.0, 'data' => Carbon::create(2026, 8, 10), 'recorrente' => true, 'dia_vencimento' => 23]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_comando_gera_alerta_de_vencimento_uma_vez(): void
    {
        $this->artisan('financas:gerar-alertas')->expectsOutputToContain('1 alerta(s) criado(s)')->assertSuccessful();
        $this->artisan('financas:gerar-alertas')->expectsOutputToContain('0 alerta(s) criado(s)')->assertSuccessful();

        $this->assertSame(1, Alerta::count());
        $this->assertStringContainsString("'Internet' vence em 23/11", Alerta::first()->mensagem);
    }

    public function test_abrir_a_pagina_de_alertas_nao_gera_alertas(): void
    {
        $this->get('/alertas')->assertOk();

        $this->assertSame(0, Alerta::count());
    }

    public function test_limite_ultrapassado_usa_valor_recalculado_sem_visitar_metas(): void
    {
        Meta::create(['titulo' => 'Mercado', 'valor_alvo' => 100.0, 'tipo' => 'limite_gasto', 'categoria' => 'Alimentação', 'data_inicio' => Carbon::create(2026, 11, 1), 'data_fim' => Carbon::create(2026, 11, 30)]);
        Despesa::create(['descricao' => 'Feira', 'valor' => 150.0, 'data' => Carbon::create(2026, 11, 5), 'categoria' => 'Alimentação']);

        $this->artisan('financas:gerar-alertas')->assertSuccessful();

        $this->assertSame(1, Alerta::where('tipo', 'limite')->count());
        $this->assertSame(150.0, Meta::first()->valor_atual);
    }

    public function test_comando_esta_agendado_todo_dia(): void
    {
        $eventos = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command ?? '', 'financas:gerar-alertas'));

        $this->assertCount(1, $eventos);
        $this->assertSame('0 7 * * *', $eventos->first()->expression);
    }
}
