<?php

namespace Tests\Feature;

use App\Models\Cartao;
use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Meta;
use App\Models\Receita;
use App\Services\AssinaturasService;
use App\Services\FaturaService;
use App\Services\OrcamentoService;
use App\Services\ReservaEmergenciaService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Valores digitados em formulários chegam como texto. Precisam ser gravados como número:
 * somas, filtros e ordenações feitos no MongoDB ignoram (ou ordenam errado) texto.
 */
class ValoresNumericosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 12));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function bruto(string $colecao, array $filtro): array
    {
        $doc = app('db')->connection('mongodb')->getDatabase()->selectCollection($colecao)->findOne($filtro);

        return (array) $doc;
    }

    public function test_formulario_grava_valor_como_numero_e_soma_no_banco_funciona(): void
    {
        $this->post('/receitas', ['descricao' => 'Freela', 'valor' => '100.50', 'data' => '2026-11-10']);
        $this->post('/despesas', ['descricao' => 'Mercado', 'valor' => '40', 'data' => '2026-11-10']);

        $this->assertIsFloat($this->bruto('receitas', ['descricao' => 'Freela'])['valor']);
        $this->assertIsFloat($this->bruto('despesas', ['descricao' => 'Mercado'])['valor']);
        $this->assertSame(100.5, (float) Receita::sum('valor'));
        $this->assertSame(40.0, (float) Despesa::sum('valor'));
    }

    public function test_dia_de_vencimento_vira_inteiro_e_recorrencia_e_reconhecida(): void
    {
        $this->post('/despesas', ['descricao' => 'Internet', 'valor' => '120', 'data' => '2026-11-10', 'recorrente' => '1', 'dia_vencimento' => '10']);

        $doc = $this->bruto('despesas', ['descricao' => 'Internet']);
        $this->assertIsInt($doc['dia_vencimento']);
        $this->assertTrue($doc['recorrente']);
        $this->assertSame(1, Despesa::query()->recorrentes()->count());
        $this->assertSame(0.0, (float) Despesa::sum('valor'));
    }

    public function test_fatura_do_cartao_soma_compras_lancadas_pelo_formulario(): void
    {
        $this->post('/cartoes', ['nome' => 'Nubank', 'dia_fechamento' => '1', 'dia_vencimento' => '8', 'limite' => '6700.00']);
        $cartao = Cartao::first();
        $this->assertIsFloat($this->bruto('cartaos', ['nome' => 'Nubank'])['limite']);
        $this->assertIsInt($this->bruto('cartaos', ['nome' => 'Nubank'])['dia_fechamento']);

        $this->post('/despesas', ['descricao' => 'Livro', 'valor' => '59.90', 'data' => '2026-11-15', 'cartao_id' => (string) $cartao->_id]);

        $this->assertSame(59.9, (new FaturaService())->faturaAtual($cartao)['total']);
    }

    public function test_orcamento_por_categoria_com_valores_do_formulario(): void
    {
        $this->post('/categorias', ['nome' => 'Lazer', 'cor' => '#ff0000', 'icone' => 'tag', 'tipo' => 'despesa', 'orcamento_mensal' => '300']);
        $this->post('/despesas', ['descricao' => 'Cinema', 'valor' => '60', 'data' => '2026-11-12', 'categoria' => 'Lazer']);

        $progresso = (new OrcamentoService())->progressoPorCategoria();

        $this->assertCount(1, $progresso);
        $this->assertSame(60.0, $progresso->first()['gasto']);
    }

    public function test_meta_de_limite_soma_despesas_do_formulario(): void
    {
        $this->post('/despesas', ['descricao' => 'Restaurante', 'valor' => '80', 'data' => '2026-11-05', 'categoria' => 'Alimentação']);
        $this->post('/metas', ['titulo' => 'Gastar pouco', 'valor_alvo' => '500', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30', 'categoria' => 'Alimentação', 'tipo' => 'limite_gasto']);

        $this->assertIsFloat($this->bruto('metas', ['titulo' => 'Gastar pouco'])['valor_alvo']);
        $this->assertSame(80.0, (float) Meta::first()->valor_atual);
    }

    public function test_reserva_de_emergencia_considera_despesas_do_formulario(): void
    {
        $this->post('/despesas', ['descricao' => 'Aluguel', 'valor' => '1500', 'data' => '2026-11-05']);

        $this->assertSame(500.0, (new ReservaEmergenciaService())->gastoMensalMedio(3));
    }

    public function test_assinaturas_ordenadas_da_mais_cara_para_a_mais_barata(): void
    {
        $this->post('/despesas', ['descricao' => 'Streaming', 'valor' => '9.90', 'data' => '2026-11-05', 'recorrente' => '1', 'dia_vencimento' => '5']);
        $this->post('/despesas', ['descricao' => 'Academia', 'valor' => '120', 'data' => '2026-11-05', 'recorrente' => '1', 'dia_vencimento' => '5']);

        $this->assertSame(['Academia', 'Streaming'], (new AssinaturasService())->listar()->pluck('descricao')->all());
    }

    public function test_campo_numerico_vazio_vira_nulo(): void
    {
        $this->post('/cartoes', ['nome' => 'Sem limite', 'dia_fechamento' => '1', 'dia_vencimento' => '8', 'limite' => '']);

        $this->assertNull($this->bruto('cartaos', ['nome' => 'Sem limite'])['limite'] ?? null);
    }
}
