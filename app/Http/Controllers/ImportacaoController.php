<?php

namespace App\Http\Controllers;

use App\Models\Cartao;
use App\Models\Categoria;
use App\Services\AplicarCategorizacaoService;
use App\Services\CacheService;
use App\Services\FaturaService;
use App\Services\ImportacaoCsvService;
use Illuminate\Http\Request;

class ImportacaoController extends Controller
{
    public function index()
    {
        return view('importacao.index', ['cartoes' => Cartao::orderBy('nome')->get()]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'arquivo' => 'required|file|max:5120',
            'cartao_id' => 'nullable|string',
        ]);

        $conteudo = file_get_contents($request->file('arquivo')->getRealPath());
        $resultado = ImportacaoCsvService::parsear($conteudo);
        $linhas = ImportacaoCsvService::marcarDuplicadas($resultado['linhas']);

        $fatura = null;
        if ($resultado['formato'] === 'fatura') {
            $fatura = $this->dadosDaFatura($request->input('cartao_id'), $linhas);
            if (is_string($fatura)) {
                return redirect()->route('importacao.index')->with('error', $fatura);
            }
        }

        $request->session()->put('importacao.linhas', $linhas);
        $request->session()->put('importacao.fatura', $fatura ? ['cartao_id' => $fatura['cartao_id'], 'vencimento' => $fatura['vencimento']->toDateString()] : null);
        // Identifica esta prévia: escolhas feitas numa prévia antiga (outra aba) não podem
        // ser aplicadas, por posição, às linhas de um arquivo enviado depois.
        $previa = (string) \Illuminate\Support\Str::uuid();
        $request->session()->put('importacao.previa', $previa);

        $itens = [];
        foreach ($linhas as $i => $linha) {
            $itens[] = [
                'indice' => $i,
                'data' => $linha['data'],
                'tipo' => $linha['tipo'],
                'descricao' => $linha['descricao'],
                'valor' => $linha['valor'],
                'categoria' => $linha['categoria'],
                'bloqueada' => $linha['duplicada'],
            ];
        }

        return view('importacao.preview', [
            'linhas' => AplicarCategorizacaoService::linhasParaRevisao($itens, Categoria::ativas()->orderBy('nome')->get()),
            'erros' => $resultado['erros'],
            'duplicadas' => count(array_filter(array_column($linhas, 'duplicada'))),
            'previa' => $previa,
            'fatura' => $fatura,
            'ignoradas' => $resultado['ignoradas'],
        ]);
    }

    /**
     * Cartão, vencimento e linhas fora do ciclo de uma fatura; ou a mensagem de erro.
     *
     * @return array{cartao_id: string, cartao: string, vencimento: \Carbon\Carbon, fora_do_ciclo: int}|string
     */
    private function dadosDaFatura(?string $cartaoId, array $linhas): array|string
    {
        $cartao = $cartaoId ? Cartao::find($cartaoId) : null;
        if (!$cartao && !$cartaoId && Cartao::count() === 1) {
            $cartao = Cartao::first();
        }
        if (!$cartao) {
            return Cartao::count() === 0
                ? 'Este arquivo é uma fatura de cartão. Cadastre o cartão antes de importar.'
                : 'Este arquivo é uma fatura de cartão. Escolha o cartão e envie de novo.';
        }
        if (empty($linhas)) {
            return 'Nenhuma compra válida encontrada na fatura.';
        }

        $ultima = collect($linhas)->max(fn ($l) => $l['data']);
        $inicio = FaturaService::calcularCiclo((int) $cartao->dia_fechamento, $ultima)['inicio'];

        return [
            'cartao_id' => (string) $cartao->_id,
            'cartao' => $cartao->nome,
            'vencimento' => FaturaService::vencimentoDaFatura($cartao, $ultima),
            'fora_do_ciclo' => count(array_filter($linhas, fn ($l) => $l['data']->lt($inicio))),
        ];
    }

    public function confirmar(Request $request)
    {
        $linhas = $request->session()->get('importacao.linhas', []);

        if (empty($linhas)) {
            return redirect()->route('importacao.index')
                ->with('error', 'Nenhuma linha para importar. Envie o arquivo novamente.');
        }

        $escolhas = $request->input('escolhas', []);
        if (!empty($escolhas) && $request->input('previa') !== $request->session()->get('importacao.previa')) {
            return redirect()->route('importacao.index')
                ->with('error', 'A prévia mudou (outro arquivo foi enviado depois). Envie o arquivo e revise de novo.');
        }
        $fatura = $request->session()->get('importacao.fatura');
        $criadas = (new ImportacaoCsvService())->importar($linhas, is_array($escolhas) ? $escolhas : [], $fatura);
        $ignoradas = count($linhas) - $criadas;
        $conciliados = (new \App\Services\ConciliacaoFaturaService())->conciliar();

        $request->session()->forget(['importacao.linhas', 'importacao.previa', 'importacao.fatura']);
        CacheService::clearReceitas();
        CacheService::clearDespesas();

        return redirect()->route('financas.index')
            ->with('success', "{$criadas} lançamento(s) importado(s) com sucesso!"
                . ($ignoradas > 0 ? " {$ignoradas} já importado(s) antes foram ignorado(s)." : '')
                . ($conciliados['pagamentos'] + $conciliados['pix'] > 0
                    ? " Para não contar o cartão duas vezes, {$conciliados['pagamentos']} pagamento(s) de fatura e {$conciliados['pix']} Pix no Crédito do extrato viraram transferência."
                    : ''));
    }

    public function cancelar(Request $request)
    {
        $request->session()->forget(['importacao.linhas', 'importacao.previa', 'importacao.fatura']);

        return redirect()->route('importacao.index');
    }
}
