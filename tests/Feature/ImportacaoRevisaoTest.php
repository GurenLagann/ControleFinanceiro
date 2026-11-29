<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportacaoRevisaoTest extends TestCase
{
    private function csv(): string
    {
        return "Data;Tipo;Descricao;Valor;Categoria\n"
            . "10/11/2026;Despesa;\"Compra no débito via NuPay - Uber\";15,93;\n"
            . "11/11/2026;Despesa;\"Pagamento de fatura\";1200,00;\n"
            . "12/11/2026;Receita;\"Transferência recebida pelo Pix - EMPRESA EXEMPLO - 11.222.333/0001-81\";5000,00;\n";
    }

    private function enviar(): \Illuminate\Testing\TestResponse
    {
        return $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('extrato.csv', $this->csv())]);
    }

    private function categorias(): void
    {
        foreach ([['Transporte', 'despesa'], ['Alimentação', 'ambos'], ['Salário', 'receita']] as [$nome, $tipo]) {
            Categoria::create(['nome' => $nome, 'cor' => '#00ff88', 'icone' => 'tag', 'tipo' => $tipo, 'ativo' => true]);
        }
    }

    public function test_preview_mostra_select_por_linha_com_sugestao(): void
    {
        $this->categorias();
        Despesa::create(['descricao' => 'Compra no débito via NuPay - Uber', 'valor' => 20.0, 'data' => Carbon::create(2026, 8, 1), 'categoria' => 'Transporte']);

        $html = $this->enviar()->assertOk()->getContent();

        $this->assertStringContainsString('name="escolhas[0][valor]"', $html);
        $this->assertStringContainsString('sugerida', $html);
        $this->assertMatchesRegularExpression('/<option value="Transporte"\s+selected/', $html);
        $this->assertStringContainsString('Transferência (não conta nos totais)', $html);
        $this->assertStringContainsString('+ Nova categoria…', $html);
        $this->assertStringContainsString('Pagamento de fatura', $html);
        $this->assertStringContainsString('compras do cartão', $html); // dica
    }

    public function test_opcoes_respeitam_o_tipo_da_linha(): void
    {
        $this->categorias();

        $html = $this->enviar()->assertOk()->getContent();
        preg_match('/name="escolhas\[0\]\[valor\]"[\s\S]*?<\/select>/', $html, $despesa);
        preg_match('/name="escolhas\[2\]\[valor\]"[\s\S]*?<\/select>/', $html, $receita);

        $this->assertStringContainsString('Transporte', $despesa[0]);
        $this->assertStringNotContainsString('>Salário<', $despesa[0]);
        $this->assertStringContainsString('>Salário<', $receita[0]);
        $this->assertStringContainsString('Alimentação', $receita[0]);
    }

    public function test_confirmar_aplica_categoria_transferencia_e_sem_categoria(): void
    {
        $this->categorias();
        $this->enviar();

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [
            0 => ['valor' => 'Transporte'],
            1 => ['valor' => '__transferencia__'],
            2 => ['valor' => ''],
        ]])->assertRedirect();

        $uber = Despesa::where('descricao', 'Compra no débito via NuPay - Uber')->first();
        $fatura = Despesa::todos()->where('descricao', 'Pagamento de fatura')->first();
        $pix = Receita::todos()->where('descricao', 'like', '%EMPRESA EXEMPLO%')->first();

        $this->assertSame('Transporte', $uber->categoria);
        $this->assertTrue($fatura->transferencia);
        $this->assertNull($fatura->categoria);
        $this->assertNull($pix->categoria);
        $this->assertFalse($pix->transferencia);
    }

    public function test_nova_categoria_e_criada_ou_reutilizada(): void
    {
        $this->categorias();
        $this->enviar();

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [
            0 => ['valor' => '__nova__', 'nova' => 'Pets'],
            2 => ['valor' => '__nova__', 'nova' => 'alimentação'],
        ]])->assertRedirect();

        $pets = Categoria::where('nome', 'Pets')->first();
        $this->assertNotNull($pets);
        $this->assertSame('despesa', $pets->tipo);
        $this->assertSame('tag', $pets->icone);
        $this->assertSame('#8c94ff', $pets->cor);
        $this->assertSame(1, Categoria::where('nome', 'like', 'alimenta%')->count());
        $this->assertSame('Alimentação', Receita::todos()->where('descricao', 'like', '%EMPRESA EXEMPLO%')->first()->categoria);
        $this->assertSame('Pets', Despesa::where('descricao', 'like', '%Uber%')->first()->categoria);
    }

    public function test_nova_categoria_com_nome_vazio_salva_sem_categoria(): void
    {
        $this->enviar();

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [0 => ['valor' => '__nova__', 'nova' => '   ']]])->assertRedirect();

        $this->assertNull(Despesa::where('descricao', 'like', '%Uber%')->first()->categoria);
        $this->assertSame(0, Categoria::count());
    }

    public function test_indice_inexistente_ou_categoria_invalida_e_ignorado(): void
    {
        $this->enviar();

        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [
            99 => ['valor' => 'Transporte'],
            0 => ['valor' => 'Inexistente'],
            'x' => 'lixo',
        ]])->assertRedirect();

        $this->assertSame(2, Despesa::todos()->count());
        $this->assertNull(Despesa::where('descricao', 'like', '%Uber%')->first()->categoria);
    }

    public function test_sessao_expirada_redireciona_com_erro(): void
    {
        $this->post('/importar/confirmar', ['previa' => session('importacao.previa'), 'escolhas' => [0 => ['valor' => 'Transporte']]])
            ->assertRedirect(route('importacao.index'))
            ->assertSessionHas('error');
    }
}
