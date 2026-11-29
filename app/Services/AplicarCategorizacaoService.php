<?php

namespace App\Services;

use App\Models\Categoria;
use Illuminate\Support\Collection;

/**
 * Converte a escolha feita na tabela de revisão em categoria/transferência.
 *
 * Valores reservados: "" (sem categoria), "__transferencia__", "__nova__" (+ campo "nova").
 * Qualquer outro valor precisa ser o nome de uma categoria ativa compatível com o tipo;
 * se não for, a linha fica sem categoria (nunca grava algo que o usuário não escolheu).
 */
class AplicarCategorizacaoService
{
    public const TRANSFERENCIA = '__transferencia__';
    public const NOVA = '__nova__';
    public const COR_NOVA = '#8c94ff';

    /**
     * @param  array{valor?: mixed, nova?: mixed}  $escolha
     * @return array{categoria: ?string, transferencia: bool}
     */
    public function resolver(array $escolha, string $tipo): array
    {
        $valor = is_string($escolha['valor'] ?? null) ? trim($escolha['valor']) : '';

        if ($valor === self::TRANSFERENCIA) {
            return ['categoria' => null, 'transferencia' => true];
        }

        if ($valor === self::NOVA) {
            $nome = is_string($escolha['nova'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $escolha['nova'])) : '';

            return ['categoria' => $nome === '' ? null : $this->criarOuReutilizar($nome, $tipo), 'transferencia' => false];
        }

        if ($valor === '') {
            return ['categoria' => null, 'transferencia' => false];
        }

        $existe = Categoria::ativas()
            ->whereIn('tipo', [$tipo, 'ambos'])
            ->where('nome', $valor)
            ->exists();

        return ['categoria' => $existe ? $valor : null, 'transferencia' => false];
    }

    /**
     * Monta as linhas da tabela de revisão (importação e pendentes), com a opção pré-selecionada.
     * Ordem de preferência: categoria que a linha já traz → sugestão do histórico → sem categoria.
     *
     * @param  array<int, array{indice: string|int, data: mixed, tipo: string, descricao: string, valor: float, categoria?: ?string, bloqueada?: bool}>  $itens
     * @return array<int, array> itens + chave, selecionado, sugerida, nova, bloqueada
     */
    public static function linhasParaRevisao(array $itens, Collection $categorias): array
    {
        $compativeis = fn (string $tipo) => $categorias->filter(fn ($c) => in_array($c->tipo, [$tipo, 'ambos'], true))->pluck('nome')->all();
        $sugestoes = (new SugestaoCategoriaService())->sugerir(
            array_values(array_unique(array_map(fn ($i) => $i['descricao'], array_filter($itens, fn ($i) => empty($i['categoria'])))))
        );

        return array_map(function ($item) use ($compativeis, $sugestoes) {
            $opcoes = $compativeis($item['tipo']);
            $linha = $item + ['chave' => SugestaoCategoriaService::chave($item['descricao']), 'selecionado' => '', 'sugerida' => false, 'nova' => '', 'bloqueada' => false];
            $atual = trim((string) ($item['categoria'] ?? ''));

            if ($atual !== '') {
                if (in_array($atual, $opcoes, true)) {
                    $linha['selecionado'] = $atual;
                } else {
                    $linha['selecionado'] = self::NOVA;   // categoria vinda do CSV que ainda não existe
                    $linha['nova'] = $atual;
                }
            } elseif (isset($sugestoes[$item['descricao']])) {
                $sugestao = $sugestoes[$item['descricao']];
                if ($sugestao === self::TRANSFERENCIA || in_array($sugestao, $opcoes, true)) {
                    $linha['selecionado'] = $sugestao;
                    $linha['sugerida'] = true;
                }
            }

            $linha['opcoes'] = $opcoes;

            return $linha;
        }, $itens);
    }

    private function criarOuReutilizar(string $nome, string $tipo): string
    {
        $chave = mb_strtolower($nome);
        $existente = Categoria::all()->first(fn ($c) => mb_strtolower($c->nome) === $chave);

        if ($existente) {
            // Reutilizada para outro tipo (ex.: Pix enviado e recebido da mesma pessoa) ou inativa:
            // ajusta para continuar aparecendo nas opções desta linha.
            $ajustes = [];
            if (!in_array($existente->tipo, [$tipo, 'ambos'], true)) {
                $ajustes['tipo'] = 'ambos';
            }
            if (!$existente->ativo) {
                $ajustes['ativo'] = true;
            }
            if ($ajustes) {
                $existente->update($ajustes);
            }

            return $existente->nome;
        }

        Categoria::create([
            'nome' => mb_substr($nome, 0, 100),
            'tipo' => $tipo,
            'icone' => 'tag',
            'cor' => self::COR_NOVA,
            'ativo' => true,
        ]);

        return mb_substr($nome, 0, 100);
    }
}
