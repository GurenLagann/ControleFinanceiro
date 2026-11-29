<?php

namespace Tests\Feature;

use App\Models\Meta;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

/** #10: cada meta conta por uma única fonte — lançamentos (automática) ou aportes manuais. */
class MetaFonteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 12));
        Receita::create(['descricao' => 'Freela', 'valor' => 300.0, 'data' => Carbon::create(2026, 11, 10)]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function criar(array $dados): Meta
    {
        $this->post('/metas', $dados + ['titulo' => 'Viagem', 'valor_alvo' => '1000', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30'])->assertRedirect();

        return Meta::latest('_id')->first();
    }

    private function aportar(Meta $meta, string $valor): \Illuminate\Testing\TestResponse
    {
        return $this->post("/metas/{$meta->_id}/contribuicoes", ['valor' => $valor, 'data' => '2026-11-12']);
    }

    public function test_meta_por_aportes_conta_so_os_aportes(): void
    {
        $meta = $this->criar(['tipo' => 'economia', 'fonte' => 'aportes']);
        $this->aportar($meta, '200');

        $meta = Meta::find((string) $meta->_id);
        $this->assertSame('aportes', $meta->fonte);
        $this->assertSame(200.0, $meta->valor_total);
        $this->assertSame(20.0, $meta->progresso);
    }

    public function test_meta_automatica_conta_so_os_lancamentos_e_recusa_aporte(): void
    {
        $meta = $this->criar(['tipo' => 'receita', 'fonte' => 'automatica']);

        $this->aportar($meta, '200')->assertSessionHas('error');

        $meta = Meta::find((string) $meta->_id);
        $this->assertSame([], $meta->contribuicoes ?? []);
        $this->assertSame(300.0, $meta->valor_total);
    }

    public function test_limite_de_gasto_e_sempre_automatico(): void
    {
        $meta = $this->criar(['tipo' => 'limite_gasto', 'fonte' => 'aportes']);

        $this->assertSame('automatica', Meta::find((string) $meta->_id)->fonte);
    }

    public function test_meta_antiga_sem_fonte_e_automatica_e_ignora_aportes_antigos(): void
    {
        $meta = Meta::create(['titulo' => 'Antiga', 'valor_alvo' => 1000.0, 'valor_atual' => 300.0, 'tipo' => 'receita', 'data_inicio' => Carbon::create(2026, 11, 1), 'data_fim' => Carbon::create(2026, 11, 30), 'contribuicoes' => [['id' => 'x', 'valor' => 300.0, 'data' => '2026-11-10', 'descricao' => '']]]);

        $this->assertSame('automatica', $meta->fonte);
        $this->assertSame(300.0, $meta->valor_total);
    }

    public function test_tela_mostra_botao_de_aporte_so_nas_metas_por_aportes(): void
    {
        $this->criar(['tipo' => 'economia', 'fonte' => 'aportes', 'titulo' => 'Viagem A']);
        $this->criar(['tipo' => 'receita', 'fonte' => 'automatica', 'titulo' => 'Viagem B']);

        $html = $this->get('/metas')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'onclick="abrirModalContribuir('));
        $this->assertStringContainsString('Pelos lançamentos', $html);
        $this->assertStringContainsString('Por aportes', $html);
    }
}
