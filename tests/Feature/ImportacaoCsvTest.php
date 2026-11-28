<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Receita;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportacaoCsvTest extends TestCase
{
    protected function csvValido(): string
    {
        return "Data;Tipo;Descricao;Valor;Categoria\n"
            . "28/08/2026;Receita;\"Salario Importado Teste\";3000,00;\"Salario\"\n"
            . "linha invalida sem campos suficientes\n"
            . "05/01/2026;Despesa;\"Mercado Importado Teste\";150,50;\"Alimentacao\"\n";
    }

    public function test_pagina_importar_carrega_com_sucesso(): void
    {
        $response = $this->get('/importar');

        $response->assertStatus(200);
        $response->assertViewIs('importacao.index');
    }

    public function test_preview_mostra_linhas_validas_e_conta_erros(): void
    {
        $arquivo = UploadedFile::fake()->createWithContent('extrato.csv', $this->csvValido());

        $response = $this->post('/importar/preview', ['arquivo' => $arquivo]);

        $response->assertViewIs('importacao.preview');
        $response->assertViewHas('linhas', fn ($linhas) => count($linhas) === 2);
        $response->assertViewHas('erros', 1);
    }

    public function test_confirmar_importacao_cria_receitas_e_despesas(): void
    {
        $arquivo = UploadedFile::fake()->createWithContent('extrato.csv', $this->csvValido());
        $this->post('/importar/preview', ['arquivo' => $arquivo]);

        $response = $this->post('/importar/confirmar');

        $response->assertRedirect('/');

        $receita = Receita::where('descricao', 'Salario Importado Teste')->first();
        $despesa = Despesa::where('descricao', 'Mercado Importado Teste')->first();

        $this->assertNotNull($receita);
        $this->assertSame(3000.0, (float) $receita->valor);
        $this->assertNotNull($despesa);
        $this->assertSame(150.50, (float) $despesa->valor);

        $receita->delete();
        $despesa->delete();
    }

    public function test_reimportar_mesmo_arquivo_nao_duplica_lancamentos(): void
    {
        $csv = $this->csvValido();

        $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('extrato.csv', $csv)]);
        $this->post('/importar/confirmar');

        $response = $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('extrato.csv', $csv)]);
        $response->assertViewHas('duplicadas', 2);
        $response->assertSee('Já importado');

        $this->post('/importar/confirmar');

        $this->assertSame(1, Receita::where('descricao', 'Salario Importado Teste')->count());
        $this->assertSame(1, Despesa::where('descricao', 'Mercado Importado Teste')->count());
    }

    public function test_arquivo_com_linhas_ja_importadas_cria_so_as_novas(): void
    {
        $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('a.csv', $this->csvValido())]);
        $this->post('/importar/confirmar');

        $novo = $this->csvValido() . "06/01/2026;Despesa;\"Farmacia Importada Teste\";40,00;\"Saude\"\n";
        $this->post('/importar/preview', ['arquivo' => UploadedFile::fake()->createWithContent('b.csv', $novo)]);
        $this->post('/importar/confirmar')->assertSessionHas('success', fn ($msg) => str_contains($msg, '1 lançamento'));

        $this->assertSame(1, Despesa::where('descricao', 'Mercado Importado Teste')->count());
        $this->assertSame(1, Despesa::where('descricao', 'Farmacia Importada Teste')->count());
    }
}
