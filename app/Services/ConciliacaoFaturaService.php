<?php

namespace App\Services;

use App\Models\Cartao;
use App\Models\Despesa;
use App\Models\Receita;

/**
 * Evita contar o cartão duas vezes depois que a fatura é importada:
 * - "Pagamento de fatura" do extrato vira transferência quando a fatura que ele paga
 *   (vencimento = primeiro dia de vencimento a partir do pagamento) foi importada;
 * - o par do Pix no Crédito no extrato (+X "Valor adicionado ... Pix no Crédito" e −X Pix
 *   enviado, mesmo identificador) vira transferência quando casa com a linha
 *   "Pix no Crédito - NOME" da fatura, que é o gasto real (com juros).
 * Meses sem fatura importada ficam como estão. Idempotente; a ordem das importações não importa.
 */
class ConciliacaoFaturaService
{
    public const JANELA_PIX_DIAS = 7;

    /**
     * @return array{pagamentos: int, pix: int} quantos lançamentos foram conciliados nesta execução
     */
    public function conciliar(): array
    {
        $linhasFatura = Despesa::todos()->whereNotNull('fatura_vencimento')->get();

        if ($linhasFatura->isEmpty()) {
            return ['pagamentos' => 0, 'pix' => 0];
        }

        return [
            'pagamentos' => $this->conciliarPagamentos($linhasFatura),
            'pix' => $this->conciliarPix($linhasFatura),
        ];
    }

    private function conciliarPagamentos($linhasFatura): int
    {
        // cartao_id => [vencimento Y-m-d => true]
        $importadas = [];
        foreach ($linhasFatura as $linha) {
            $importadas[(string) $linha->cartao_id][$linha->fatura_vencimento->toDateString()] = true;
        }
        $cartoes = Cartao::whereIn('_id', array_keys($importadas))->get();

        $pagamentos = Despesa::query()   // escopos: já exclui transferências e modelos de recorrência
            ->whereNull('cartao_id')
            ->get()
            ->filter(fn ($d) => mb_strtolower(trim((string) $d->descricao)) === 'pagamento de fatura');

        $marcados = 0;
        foreach ($pagamentos as $pagamento) {
            $pagaFaturaImportada = $cartoes->contains(function ($cartao) use ($pagamento, $importadas) {
                $vencimento = FaturaService::proximoVencimento((int) $cartao->dia_vencimento, $pagamento->data)->toDateString();

                return isset($importadas[(string) $cartao->_id][$vencimento]);
            });

            if ($pagaFaturaImportada) {
                $pagamento->update(['transferencia' => true]);
                $marcados++;
            }
        }

        return $marcados;
    }

    private function conciliarPix($linhasFatura): int
    {
        $pixFatura = $linhasFatura
            ->filter(fn ($d) => preg_match('/^pix no cr[eé]dito\s+-/iu', (string) $d->descricao))
            ->sortBy('data');

        if ($pixFatura->isEmpty()) {
            return 0;
        }

        $jaCasadas = array_flip(Despesa::todos()->whereNotNull('conciliado_com')->pluck('conciliado_com')->map(fn ($id) => (string) $id)->all());
        $casados = 0;

        foreach ($pixFatura as $linha) {
            $idFatura = (string) $linha->_id;
            if (isset($jaCasadas[$idFatura])) {
                continue;
            }

            $par = $this->encontrarPar($linha);
            if (!$par) {
                continue;
            }

            [$entrada, $saida] = $par;
            $saida->update(['transferencia' => true, 'conciliado_com' => $idFatura]);
            $entrada->update(['transferencia' => true, 'conciliado_com' => $idFatura]);
            $jaCasadas[$idFatura] = true;
            $casados++;
        }

        return $casados;
    }

    /**
     * Par +X/−X do extrato para a linha da fatura: Pix enviado para a mesma pessoa até
     * JANELA_PIX_DIAS antes, com a receita "Valor adicionado ... Pix no Crédito" de mesmo
     * identificador (ou, sem identificador, mesma data e valor). Mais próximo na data vence; empate, valor mais próximo.
     *
     * @return array{0: Receita, 1: Despesa}|null
     */
    private function encontrarPar(Despesa $linha): ?array
    {
        $chave = SugestaoCategoriaService::chave((string) $linha->descricao);
        $fim = $linha->data->copy()->endOfDay();
        $inicio = $linha->data->copy()->subDays(self::JANELA_PIX_DIAS)->startOfDay();

        $candidatas = Despesa::todos()
            ->whereNull('cartao_id')
            ->whereNull('conciliado_com')
            ->whereBetween('data', [$inicio, $fim])
            ->get()
            ->filter(fn ($d) => SugestaoCategoriaService::chave((string) $d->descricao) === $chave)
            ->sortBy(fn ($d) => [$linha->data->diffInDays($d->data, true), abs((float) $linha->valor - (float) $d->valor)]);

        foreach ($candidatas as $saida) {
            // Mesmo identificador Nubank; extratos importados antes do identificador: mesma data e valor.
            $consulta = Receita::todos()->whereNull('conciliado_com');
            $consulta = $saida->importacao_id
                ? $consulta->where('importacao_id', $saida->importacao_id)
                : $consulta->where('data', $saida->data)->where('valor', (float) $saida->valor);

            $entrada = $consulta->get()->first(fn ($r) => preg_match('/pix no cr[eé]dito/iu', (string) $r->descricao));

            if ($entrada) {
                return [$entrada, $saida];
            }
        }

        return null;
    }
}
