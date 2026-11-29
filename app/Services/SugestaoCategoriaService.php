<?php

namespace App\Services;

use App\Models\Despesa;
use App\Models\Receita;

/**
 * Sugere a categoria de um lançamento a partir das escolhas anteriores do usuário.
 * As sugestões só pré-preenchem a tabela de revisão; nada é salvo sem confirmação.
 */
class SugestaoCategoriaService
{
    public const TRANSFERENCIA = '__transferencia__';

    /**
     * Chave que agrupa lançamentos "iguais":
     * - Pix/transferências (inclusive "Pix no Crédito - X" da fatura): o nome da contraparte ("pix:fulano de tal");
     * - demais: a descrição sem números, documentos mascarados e espaços extras.
     */
    public static function chave(string $descricao): string
    {
        if (preg_match('/(?:\bpix(?:\s+no\s+cr[eé]dito)?|\brecebida|\benviada)\s+-\s+(.+?)(?:\s+-\s+|$)/iu', $descricao, $m)) {
            return 'pix:' . self::normalizarEspacos(mb_strtolower($m[1]));
        }

        $texto = mb_strtolower($descricao);
        $texto = preg_replace('/[0-9•.\/]+/u', ' ', $texto);

        return trim(self::normalizarEspacos($texto), " -");
    }

    /**
     * @param  array<int, string>  $descricoes
     * @return array<string, string> descrição => nome da categoria ou self::TRANSFERENCIA
     */
    public function sugerir(array $descricoes): array
    {
        $porChave = [];
        $consultas = [Receita::comTransferencias(), Despesa::comTransferencias()];

        foreach ($consultas as $consulta) {
            $historico = $consulta
                ->where(fn ($q) => $q->where('transferencia', true)->orWhere(fn ($q2) => $q2->whereNotNull('categoria')->where('categoria', '!=', '')))
                ->orderBy('data', 'desc')
                ->get(['descricao', 'categoria', 'transferencia', 'data']);

            foreach ($historico as $lanc) {
                $chave = self::chave((string) $lanc->descricao);
                $valor = $lanc->transferencia ? self::TRANSFERENCIA : $lanc->categoria;
                // mais recente vence entre receitas e despesas
                if (!isset($porChave[$chave]) || $lanc->data > $porChave[$chave]['data']) {
                    $porChave[$chave] = ['valor' => $valor, 'data' => $lanc->data];
                }
            }
        }

        $sugestoes = [];
        foreach ($descricoes as $descricao) {
            $chave = self::chave($descricao);
            if (isset($porChave[$chave])) {
                $sugestoes[$descricao] = $porChave[$chave]['valor'];
            }
        }

        return $sugestoes;
    }

    private static function normalizarEspacos(string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', $texto));
    }
}
