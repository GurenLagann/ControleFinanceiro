<?php

namespace App\Services;

use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;

class ImportacaoCsvService
{
    /**
     * Formato esperado: Data;Tipo;Descricao;Valor;Categoria
     * (o mesmo formato gerado por ExportController::transacoesCsv)
     *
     * @return array{data: Carbon, tipo: string, descricao: string, valor: float, categoria: ?string}|null
     */
    public static function parsearLinha(string $linha): ?array
    {
        $campos = str_getcsv(trim($linha), ';');

        if (count($campos) < 5) {
            return null;
        }

        [$dataStr, $tipoStr, $descricao, $valorStr, $categoria] = $campos;

        try {
            $data = Carbon::createFromFormat('d/m/Y', trim($dataStr))->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }

        if (! $data || $data->format('d/m/Y') !== trim($dataStr)) {
            return null;
        }

        $tipo = strtolower(trim($tipoStr));
        if (! in_array($tipo, ['receita', 'despesa'], true)) {
            return null;
        }

        $descricao = trim($descricao);
        if ($descricao === '') {
            return null;
        }

        $valorNormalizado = self::normalizarValor($valorStr);
        if ($valorNormalizado === null) {
            return null;
        }

        $categoria = trim($categoria);

        return [
            'data' => $data,
            'tipo' => $tipo,
            'descricao' => $descricao,
            // O tipo já define o sinal; um valor negativo não pode inverter os totais.
            'valor' => abs($valorNormalizado),
            'categoria' => $categoria !== '' ? $categoria : null,
        ];
    }

    /**
     * Formato alternativo aceito: extrato do Nubank
     * Data,Valor,Identificador,Descrição (separado por vírgula, sem Tipo/Categoria)
     * Valor negativo vira despesa, valor positivo vira receita.
     *
     * @return array{data: Carbon, tipo: string, descricao: string, valor: float, categoria: ?string}|null
     */
    public static function parsearLinhaNubank(string $linha): ?array
    {
        $campos = str_getcsv(trim($linha), ',');

        if (count($campos) < 4) {
            return null;
        }

        [$dataStr, $valorStr, $identificador, $descricao] = $campos;

        try {
            $data = Carbon::createFromFormat('d/m/Y', trim($dataStr))->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }

        if (! $data || $data->format('d/m/Y') !== trim($dataStr)) {
            return null;
        }

        $valorStr = trim($valorStr);
        if (! is_numeric($valorStr)) {
            return null;
        }

        $descricao = trim($descricao);
        if ($descricao === '') {
            return null;
        }

        $valor = (float) $valorStr;

        return [
            'data' => $data,
            'tipo' => $valor < 0 ? 'despesa' : 'receita',
            'descricao' => $descricao,
            'valor' => abs($valor),
            'categoria' => null,
            'identificador' => trim($identificador) !== '' ? 'nubank:' . trim($identificador) : null,
        ];
    }

    /**
     * @return array{linhas: array<int, array>, erros: int}
     */
    public static function parsear(string $conteudo): array
    {
        $conteudo = self::normalizarConteudo($conteudo);
        $todasLinhas = preg_split('/\r\n|\r|\n/', trim($conteudo));
        $cabecalho = array_shift($todasLinhas);
        $linhasDados = $todasLinhas;

        $formatoNubank = str_starts_with(trim($cabecalho ?? ''), 'Data,Valor,Identificador');

        $linhas = [];
        $erros = 0;
        $ocorrencias = [];

        foreach ($linhasDados as $linha) {
            if (trim($linha) === '') {
                continue;
            }

            $parsed = $formatoNubank
                ? self::parsearLinhaNubank($linha)
                : self::parsearLinha($linha);

            if ($parsed) {
                if (empty($parsed['identificador'])) {
                    // Sem ID do banco: usa um hash do conteúdo. O nº da ocorrência no arquivo
                    // diferencia lançamentos legítimos iguais (ex.: dois cafés no mesmo dia).
                    $chave = implode('|', [$parsed['data']->format('Y-m-d'), $parsed['tipo'], mb_strtolower($parsed['descricao']), number_format($parsed['valor'], 2, '.', '')]);
                    $ocorrencias[$chave] = ($ocorrencias[$chave] ?? 0) + 1;
                    $parsed['identificador'] = 'csv:' . sha1($chave . '|' . $ocorrencias[$chave]);
                }
                $linhas[] = $parsed;
            } else {
                $erros++;
            }
        }

        return ['linhas' => $linhas, 'erros' => $erros];
    }

    /**
     * Remove o BOM e converte arquivos em Latin-1/Windows-1252 (comuns em extratos) para UTF-8.
     */
    public static function normalizarConteudo(string $conteudo): string
    {
        if (str_starts_with($conteudo, "\xEF\xBB\xBF")) {
            $conteudo = substr($conteudo, 3);
        }

        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }

        return $conteudo;
    }

    /**
     * Converte um valor em texto para float, aceitando vírgula ou ponto como separador decimal.
     * Quando os dois aparecem, o último é o decimal. Só ponto: "1.234" é milhar, "45.90" é decimal.
     */
    public static function normalizarValor(string $valor): ?float
    {
        $valor = trim($valor);
        $temVirgula = str_contains($valor, ',');
        $temPonto = str_contains($valor, '.');

        if ($temVirgula && $temPonto) {
            $decimal = strrpos($valor, ',') > strrpos($valor, '.') ? ',' : '.';
            $milhar = $decimal === ',' ? '.' : ',';
            $valor = str_replace([$milhar, $decimal], ['', '.'], $valor);
        } elseif ($temVirgula) {
            $valor = substr_count($valor, ',') === 1 ? str_replace(',', '.', $valor) : str_replace(',', '', $valor);
        } elseif ($temPonto && preg_match('/^-?\d{1,3}(\.\d{3})+$/', $valor)) {
            $valor = str_replace('.', '', $valor);
        }

        return is_numeric($valor) ? (float) $valor : null;
    }

    /**
     * Marca as linhas cujo identificador já existe no banco (importadas antes).
     *
     * @param  array<int, array>  $linhas
     * @return array<int, array>
     */
    public static function marcarDuplicadas(array $linhas): array
    {
        $ids = array_values(array_filter(array_column($linhas, 'identificador')));

        $existentes = array_flip(array_merge(
            Receita::todos()->whereIn('importacao_id', $ids)->pluck('importacao_id')->all(),
            Despesa::todos()->whereIn('importacao_id', $ids)->pluck('importacao_id')->all(),
        ));

        return array_map(function ($linha) use ($existentes) {
            $linha['duplicada'] = isset($existentes[$linha['identificador'] ?? '']);

            return $linha;
        }, $linhas);
    }

    /**
     * Cria as receitas/despesas a partir das linhas ja validadas.
     *
     * @param  array<int, array>  $linhas
     */
    /**
     * @param  array<int, array>  $linhas  linhas da prévia (índice = posição na tabela de revisão)
     * @param  array<int|string, mixed>  $escolhas  escolhas da tabela: [indice => ['valor' => ..., 'nova' => ...]]
     */
    public function importar(array $linhas, array $escolhas = []): int
    {
        $criadas = 0;
        $aplicar = new AplicarCategorizacaoService();

        // Revalida no momento da gravação: o banco pode ter mudado desde a prévia.
        foreach (self::marcarDuplicadas($linhas) as $indice => $linha) {
            if ($linha['duplicada']) {
                continue;
            }

            // Sem escolha para a linha (ex.: importação antiga): mantém a categoria do CSV.
            $escolha = $escolhas[$indice] ?? null;
            $categorizacao = is_array($escolha)
                ? $aplicar->resolver($escolha, $linha['tipo'])
                : ['categoria' => $linha['categoria'], 'transferencia' => false];

            $dados = [
                'descricao' => $linha['descricao'],
                'valor' => $linha['valor'],
                'data' => $linha['data'],
                'categoria' => $categorizacao['categoria'],
                'transferencia' => $categorizacao['transferencia'],
                'ativo' => true,
                'importacao_id' => $linha['identificador'] ?? null,
            ];

            if ($linha['tipo'] === 'receita') {
                $dados['recorrente'] = false;
                Receita::create($dados);
            } else {
                $dados['recorrente'] = false;
                $dados['parcelado'] = false;
                Despesa::create($dados);
            }

            $criadas++;
        }

        return $criadas;
    }
}
