<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Receita;
use App\Services\AplicarCategorizacaoService;
use App\Services\CacheService;
use App\Services\PendentesCategorizacaoService;
use Illuminate\Http\Request;

class CategorizacaoController extends Controller
{
    public function index()
    {
        $pendentes = PendentesCategorizacaoService::listar();

        return view('categorizacao.index', [
            'linhas' => AplicarCategorizacaoService::linhasParaRevisao($pendentes['itens'], Categoria::ativas()->orderBy('nome')->get()),
            'total' => $pendentes['total'],
            'naoExibidas' => max(0, $pendentes['total'] - PendentesCategorizacaoService::LIMITE),
        ]);
    }

    public function salvar(Request $request)
    {
        $escolhas = $request->input('escolhas', []);
        $aplicar = new AplicarCategorizacaoService();
        $models = ['receita' => Receita::class, 'despesa' => Despesa::class];
        $alterados = 0;

        foreach (is_array($escolhas) ? $escolhas : [] as $indice => $escolha) {
            if (!is_array($escolha) || !str_contains((string) $indice, ':')) {
                continue;
            }
            [$tipo, $id] = explode(':', (string) $indice, 2);
            if (!isset($models[$tipo])) {
                continue;
            }

            $resultado = $aplicar->resolver($escolha, $tipo);
            if ($resultado['categoria'] === null && !$resultado['transferencia']) {
                continue; // linha não alterada: continua pendente
            }

            // Escopos padrão: só lançamentos reais (nunca altera modelo recorrente ou transferência por aqui).
            $lancamento = $models[$tipo]::find($id);
            if (!$lancamento) {
                continue;
            }

            $lancamento->update($resultado);
            $alterados++;
        }

        CacheService::clearReceitas();
        CacheService::clearDespesas();

        return redirect()->route('categorizacao.index')
            ->with('success', "{$alterados} lançamento(s) categorizado(s).");
    }
}
