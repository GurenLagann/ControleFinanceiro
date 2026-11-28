<?php

namespace Tests\Unit;

use App\Services\ImportacaoCsvService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImportacaoCsvRobustezTest extends TestCase
{
    private const CABECALHO = "Data;Tipo;Descricao;Valor;Categoria\n";

    private function primeiraLinha(string $conteudo): ?array
    {
        return ImportacaoCsvService::parsear($conteudo)['linhas'][0] ?? null;
    }

    #[DataProvider('valoresProvider')]
    public function test_interpreta_separador_decimal_corretamente(string $valor, float $esperado): void
    {
        $linha = $this->primeiraLinha(self::CABECALHO . "10/11/2026;despesa;Mercado;{$valor};");

        $this->assertNotNull($linha, "valor '{$valor}' deveria ser aceito");
        $this->assertSame($esperado, $linha['valor']);
    }

    public static function valoresProvider(): array
    {
        return [
            'virgula decimal' => ['45,90', 45.90],
            'milhar e virgula' => ['1.234,56', 1234.56],
            'ponto decimal' => ['45.90', 45.90],
            'ponto decimal 1 casa' => ['45.9', 45.9],
            'virgula milhar e ponto decimal' => ['1,234.56', 1234.56],
            'milhar com ponto sem decimais' => ['1.234', 1234.0],
            'inteiro' => ['300', 300.0],
        ];
    }

    public function test_valor_negativo_no_formato_proprio_vira_positivo(): void
    {
        $linha = $this->primeiraLinha(self::CABECALHO . "10/11/2026;despesa;Mercado;-45,90;");

        $this->assertSame('despesa', $linha['tipo']);
        $this->assertSame(45.90, $linha['valor']);
    }

    public function test_arquivo_latin1_e_convertido_para_utf8(): void
    {
        $conteudo = mb_convert_encoding(self::CABECALHO . "10/11/2026;despesa;Pão de Açúcar;10,00;Alimentação", 'ISO-8859-1', 'UTF-8');

        $linha = $this->primeiraLinha($conteudo);

        $this->assertSame('Pão de Açúcar', $linha['descricao']);
        $this->assertSame('Alimentação', $linha['categoria']);
    }

    public function test_bom_utf8_nao_impede_deteccao_do_formato_nubank(): void
    {
        $conteudo = "\xEF\xBB\xBFData,Valor,Identificador,Descrição\n10/11/2026,-45.90,abc-123,Compra no débito";

        $resultado = ImportacaoCsvService::parsear($conteudo);

        $this->assertSame(0, $resultado['erros']);
        $this->assertCount(1, $resultado['linhas']);
        $this->assertSame('despesa', $resultado['linhas'][0]['tipo']);
    }

    public function test_nubank_usa_identificador_do_banco(): void
    {
        $linha = $this->primeiraLinha("Data,Valor,Identificador,Descrição\n10/11/2026,-45.90,abc-123,Compra");

        $this->assertSame('nubank:abc-123', $linha['identificador']);
    }

    public function test_linhas_identicas_no_mesmo_arquivo_recebem_identificadores_diferentes(): void
    {
        $resultado = ImportacaoCsvService::parsear(self::CABECALHO
            . "10/11/2026;despesa;Cafe;5,00;\n"
            . "10/11/2026;despesa;Cafe;5,00;\n");

        $this->assertCount(2, $resultado['linhas']);
        $this->assertNotSame($resultado['linhas'][0]['identificador'], $resultado['linhas'][1]['identificador']);
    }

    public function test_identificador_e_estavel_entre_importacoes(): void
    {
        $csv = self::CABECALHO . "10/11/2026;despesa;Cafe;5,00;\n";

        $this->assertSame(
            ImportacaoCsvService::parsear($csv)['linhas'][0]['identificador'],
            ImportacaoCsvService::parsear($csv)['linhas'][0]['identificador'],
        );
    }
}
