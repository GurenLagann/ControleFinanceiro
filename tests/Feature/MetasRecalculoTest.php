<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Despesa;
use App\Models\Meta;
use Carbon\Carbon;
use Tests\TestCase;

class MetasRecalculoTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function meta(): Meta
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 12));

        return Meta::create(['titulo' => 'Mercado', 'valor_alvo' => 500.0, 'data_inicio' => Carbon::create(2026, 11, 1), 'data_fim' => Carbon::create(2026, 11, 30), 'tipo' => 'limite_gasto', 'categoria' => 'Alimentação']);
    }

    public function test_visitar_metas_sem_mudanca_nao_grava(): void
    {
        $meta = $this->meta();
        Despesa::create(['descricao' => 'Feira', 'valor' => 80.0, 'data' => Carbon::create(2026, 11, 5), 'categoria' => 'Alimentação']);
        $this->get('/metas')->assertOk();   // primeira visita atualiza 0 -> 80

        $logs = AuditLog::count();
        $atualizada = Meta::find((string) $meta->_id)->updated_at;

        $this->get('/metas')->assertOk();
        $this->get('/metas')->assertOk();

        $this->assertSame($logs, AuditLog::count());
        $this->assertEquals($atualizada, Meta::find((string) $meta->_id)->updated_at);
    }

    public function test_valor_mudou_entao_grava(): void
    {
        $meta = $this->meta();
        $this->get('/metas');
        Despesa::create(['descricao' => 'Feira', 'valor' => 80.0, 'data' => Carbon::create(2026, 11, 5), 'categoria' => 'Alimentação']);

        $this->get('/metas')->assertOk()->assertSee('80,00');

        $this->assertSame(80.0, Meta::find((string) $meta->_id)->valor_atual);
    }
}
