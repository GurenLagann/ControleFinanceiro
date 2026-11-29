<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Correções dos achados da revisão final da branch de categorização.
 */
class RevisaoFinalTest extends TestCase
{
    private function preview(string $linha): \Illuminate\Testing\TestResponse
    {
        $csv = "Data;Tipo;Descricao;Valor;Categoria\n" . $linha . "\n";

        return $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('e.csv', $csv)]);
    }

    public function test_escolhas_de_uma_previa_substituida_nao_sao_aplicadas(): void
    {
        $previaA = $this->preview('10/11/2026;Despesa;"Arquivo A";10,00;')->getContent();
        preg_match('/name="previa" value="([^"]+)"/', $previaA, $m);
        $this->assertNotEmpty($m, 'a prévia deve enviar seu identificador');

        // outra aba: novo arquivo substitui a prévia na sessão
        $this->preview('11/11/2026;Despesa;"Arquivo B";20,00;');

        $this->post('/importar/confirmar', ['previa' => $m[1], 'escolhas' => [0 => ['valor' => '__transferencia__']]])
            ->assertRedirect(route('importacao.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Despesa::todos()->count());
    }

    public function test_previa_atual_com_identificador_correto_importa(): void
    {
        $html = $this->preview('10/11/2026;Despesa;"Arquivo A";10,00;')->getContent();
        preg_match('/name="previa" value="([^"]+)"/', $html, $m);

        $this->post('/importar/confirmar', ['previa' => $m[1], 'escolhas' => [0 => ['valor' => '__transferencia__']]])->assertRedirect('/');

        $this->assertTrue(Despesa::todos()->where('descricao', 'Arquivo A')->first()->transferencia);
    }

    public function test_recorrencia_pausada_continua_visivel_no_dashboard_para_reativar(): void
    {
        Despesa::create(['descricao' => 'Academia pausada', 'valor' => 90.0, 'data' => Carbon::today(), 'recorrente' => true, 'ativo' => false, 'dia_vencimento' => 5]);
        Receita::create(['descricao' => 'Aluguel recebido pausado', 'valor' => 900.0, 'data' => Carbon::today(), 'recorrente' => true, 'ativo' => false, 'dia_vencimento' => 5]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Academia pausada');
        $response->assertSee('Aluguel recebido pausado');
        // pausadas não entram na previsão
        $response->assertViewHas('previsaoDespesas', fn ($v) => (float) $v === 0.0);
    }

    public function test_reutilizar_categoria_de_outro_tipo_vira_ambos(): void
    {
        Categoria::create(['nome' => 'Família', 'cor' => '#00ff88', 'icone' => 'tag', 'tipo' => 'receita', 'ativo' => true]);
        $this->preview('10/11/2026;Despesa;"Pix para a mãe";50,00;');

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [0 => ['valor' => '__nova__', 'nova' => 'família']]]);

        $this->assertSame('ambos', Categoria::where('nome', 'Família')->first()->tipo);
        $this->assertSame('Família', Despesa::where('descricao', 'Pix para a mãe')->first()->categoria);
    }

    public function test_reutilizar_categoria_inativa_reativa(): void
    {
        Categoria::create(['nome' => 'Pets', 'cor' => '#00ff88', 'icone' => 'tag', 'tipo' => 'despesa', 'ativo' => false]);
        $this->preview('10/11/2026;Despesa;"Ração";50,00;');

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [0 => ['valor' => '__nova__', 'nova' => 'Pets']]]);

        $this->assertTrue(Categoria::where('nome', 'Pets')->first()->ativo);
    }
}
