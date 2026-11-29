<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Services\AplicarCategorizacaoService;
use App\Services\CacheService;
use App\Services\ImportacaoCsvService;
use Illuminate\Http\Request;

class ImportacaoController extends Controller
{
    public function index()
    {
        return view('importacao.index');
    }

    public function preview(Request $request)
    {
        $request->validate([
            'arquivo' => 'required|file|max:5120',
        ]);

        $conteudo = file_get_contents($request->file('arquivo')->getRealPath());
        $resultado = ImportacaoCsvService::parsear($conteudo);
        $linhas = ImportacaoCsvService::marcarDuplicadas($resultado['linhas']);

        $request->session()->put('importacao.linhas', $linhas);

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
        ]);
    }

    public function confirmar(Request $request)
    {
        $linhas = $request->session()->get('importacao.linhas', []);

        if (empty($linhas)) {
            return redirect()->route('importacao.index')
                ->with('error', 'Nenhuma linha para importar. Envie o arquivo novamente.');
        }

        $escolhas = $request->input('escolhas', []);
        $criadas = (new ImportacaoCsvService())->importar($linhas, is_array($escolhas) ? $escolhas : []);
        $ignoradas = count($linhas) - $criadas;

        $request->session()->forget('importacao.linhas');
        CacheService::clearReceitas();
        CacheService::clearDespesas();

        return redirect()->route('financas.index')
            ->with('success', "{$criadas} lançamento(s) importado(s) com sucesso!"
                . ($ignoradas > 0 ? " {$ignoradas} já importado(s) antes foram ignorado(s)." : ''));
    }

    public function cancelar(Request $request)
    {
        $request->session()->forget('importacao.linhas');

        return redirect()->route('importacao.index');
    }
}
