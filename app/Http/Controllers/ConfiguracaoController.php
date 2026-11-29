<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Meta;
use App\Models\Alerta;
use App\Models\AuditLog;
use App\Models\Despesa;
use App\Models\Receita;
use App\Services\OrcamentoService;
use App\Services\ReservaEmergenciaService;
use App\Services\AssinaturasService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class ConfiguracaoController extends Controller
{
    // ==================== CATEGORIAS ====================

    public function categorias()
    {
        $categorias = Categoria::orderBy('nome')->get();
        return view('configuracoes.categorias', compact('categorias'));
    }

    public function storeCategoria(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:100',
            'cor' => 'required|string|max:7',
            'icone' => 'nullable|string|max:50',
            'tipo' => 'required|in:receita,despesa,ambos',
            'orcamento_mensal' => 'nullable|numeric|min:0.01',
        ]);

        $validated['ativo'] = true;

        Categoria::create($validated);

        return redirect()->route('categorias.index')
            ->with('success', 'Categoria criada com sucesso!');
    }

    public function updateCategoria(Request $request, string $id)
    {
        $categoria = Categoria::findOrFail($id);

        $validated = $request->validate([
            'nome' => 'required|string|max:100',
            'cor' => 'required|string|max:7',
            'icone' => 'nullable|string|max:50',
            'tipo' => 'required|in:receita,despesa,ambos',
            'orcamento_mensal' => 'nullable|numeric|min:0.01',
        ]);

        $categoria->update($validated);

        return redirect()->route('categorias.index')
            ->with('success', 'Categoria atualizada com sucesso!');
    }

    public function destroyCategoria(string $id)
    {
        $categoria = Categoria::findOrFail($id);
        $categoria->delete();

        return redirect()->route('categorias.index')
            ->with('success', 'Categoria removida com sucesso!');
    }

    public function toggleCategoria(string $id)
    {
        $categoria = Categoria::findOrFail($id);
        $categoria->ativo = !$categoria->ativo;
        $categoria->save();

        $status = $categoria->ativo ? 'ativada' : 'desativada';
        return redirect()->route('categorias.index')
            ->with('success', "Categoria {$status} com sucesso!");
    }

    // ==================== METAS ====================

    public function metas()
    {
        $metas = Meta::orderBy('data_fim')->get();

        // Atualizar valores atuais das metas baseado nas transacoes
        foreach ($metas as $meta) {
            $this->atualizarValorMeta($meta);
        }

        $reservaEmergencia = (new ReservaEmergenciaService())->faixaAtual();

        return view('configuracoes.metas', compact('metas', 'reservaEmergencia'));
    }

    private function atualizarValorMeta(Meta $meta)
    {
        if ($meta->por_aportes) {
            // Progresso vem só dos aportes; o valor calculado não é usado.
            $meta->valor_atual = 0;
            $meta->save();

            return;
        }

        $dataInicio = $meta->data_inicio ?? Carbon::now()->startOfMonth();
        $dataFim = $meta->data_fim ?? Carbon::now()->endOfMonth();

        if ($meta->tipo === 'economia') {
            // Meta de economia: receitas - despesas no periodo
            $receitas = Receita::whereBetween('data', [$dataInicio, $dataFim])->sum('valor');
            $despesas = Despesa::whereBetween('data', [$dataInicio, $dataFim])->sum('valor');
            $meta->valor_atual = max(0, $receitas - $despesas);
        } elseif ($meta->tipo === 'limite_gasto') {
            // Meta de limite: total de despesas no periodo (quanto menor, melhor)
            $despesas = Despesa::whereBetween('data', [$dataInicio, $dataFim]);
            if ($meta->categoria) {
                $despesas = $despesas->where('categoria', $meta->categoria);
            }
            $meta->valor_atual = $despesas->sum('valor');
        } elseif ($meta->tipo === 'receita') {
            // Meta de receita: total de receitas no periodo
            $receitas = Receita::whereBetween('data', [$dataInicio, $dataFim]);
            if ($meta->categoria) {
                $receitas = $receitas->where('categoria', $meta->categoria);
            }
            $meta->valor_atual = $receitas->sum('valor');
        }

        $meta->save();
    }

    public function storeMeta(Request $request)
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:500',
            'valor_alvo' => 'required|numeric|min:0.01',
            'data_inicio' => 'required|date',
            'data_fim' => 'required|date|after_or_equal:data_inicio',
            'categoria' => 'nullable|string|max:100',
            'tipo' => 'required|in:economia,limite_gasto,receita',
            'fonte' => 'nullable|in:automatica,aportes',
        ]);
        $validated['fonte'] = $validated['tipo'] === 'limite_gasto' ? Meta::FONTE_AUTOMATICA : ($validated['fonte'] ?? Meta::FONTE_AUTOMATICA);

        $validated['ativo'] = true;
        $validated['valor_atual'] = 0;

        $meta = Meta::create($validated);
        $this->atualizarValorMeta($meta);

        return redirect()->route('metas.index')
            ->with('success', 'Meta criada com sucesso!');
    }

    public function updateMeta(Request $request, string $id)
    {
        $meta = Meta::findOrFail($id);

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:500',
            'valor_alvo' => 'required|numeric|min:0.01',
            'data_inicio' => 'required|date',
            'data_fim' => 'required|date|after_or_equal:data_inicio',
            'categoria' => 'nullable|string|max:100',
            'tipo' => 'required|in:economia,limite_gasto,receita',
            'fonte' => 'nullable|in:automatica,aportes',
        ]);
        $validated['fonte'] = $validated['tipo'] === 'limite_gasto' ? Meta::FONTE_AUTOMATICA : ($validated['fonte'] ?? Meta::FONTE_AUTOMATICA);

        $meta->update($validated);
        $this->atualizarValorMeta($meta);

        return redirect()->route('metas.index')
            ->with('success', 'Meta atualizada com sucesso!');
    }

    public function destroyMeta(string $id)
    {
        $meta = Meta::findOrFail($id);
        $meta->delete();

        return redirect()->route('metas.index')
            ->with('success', 'Meta removida com sucesso!');
    }

    public function storeContribuicao(Request $request, string $id)
    {
        $meta = Meta::findOrFail($id);

        if (!$meta->por_aportes) {
            return redirect()->route('metas.index')
                ->with('error', 'Esta meta é acompanhada pelos lançamentos. Para usar aportes, edite a meta e escolha "Por aportes".');
        }

        $validated = $request->validate([
            'valor'    => 'required|numeric|min:0.01',
            'data'     => 'required|date',
            'descricao' => 'nullable|string|max:255',
        ]);

        $contribuicoes = $meta->contribuicoes ?? [];
        $contribuicoes[] = [
            'id'       => \Illuminate\Support\Str::uuid()->toString(),
            'valor'    => (float) $validated['valor'],
            'data'     => $validated['data'],
            'descricao' => $validated['descricao'] ?? '',
        ];

        $meta->update(['contribuicoes' => $contribuicoes]);

        return redirect()->route('metas.index')
            ->with('success', 'Valor adicionado à meta com sucesso!');
    }

    public function destroyContribuicao(string $id, string $contribId)
    {
        $meta = Meta::findOrFail($id);

        $novas = collect($meta->contribuicoes ?? [])
            ->filter(fn($c) => ($c['id'] ?? '') !== $contribId)
            ->values()
            ->toArray();

        $meta->update(['contribuicoes' => $novas]);

        return redirect()->route('metas.index')
            ->with('success', 'Contribuição removida com sucesso!');
    }

    // ==================== ALERTAS ====================

    public function alertas()
    {
        // Gerar alertas automaticos
        $this->gerarAlertasAutomaticos();

        $alertas = Alerta::orderBy('data_alerta', 'desc')->get();
        $alertasNaoLidos = Alerta::naoLidos()->count();

        return view('configuracoes.alertas', compact('alertas', 'alertasNaoLidos'));
    }

    public function storeAlerta(Request $request)
    {
        $request->validate([
            'titulo' => 'required|string|max:255',
            'mensagem' => 'nullable|string|max:500',
            'tipo' => 'required|string|in:vencimento,limite,meta,lembrete',
            'data_alerta' => 'nullable|date',
        ]);

        // Construir mensagem baseada no tipo
        $mensagem = $request->mensagem;

        switch ($request->tipo) {
            case 'vencimento':
                $valor = $request->valor ? 'R$ ' . number_format($request->valor, 2, ',', '.') : '';
                $dataFormatada = $request->data_alerta ? Carbon::parse($request->data_alerta)->format('d/m/Y') : '';
                $mensagem = $mensagem ?: "Vencimento: {$dataFormatada}" . ($valor ? " - Valor: {$valor}" : '');
                break;

            case 'limite':
                $limite = $request->valor_limite ? 'R$ ' . number_format($request->valor_limite, 2, ',', '.') : '';
                $atual = $request->valor_atual ? 'R$ ' . number_format($request->valor_atual, 2, ',', '.') : '';
                $mensagem = $mensagem ?: "Limite: {$limite}" . ($atual ? " | Atual: {$atual}" : '');
                break;

            case 'meta':
                $alvo = $request->valor_alvo ? 'R$ ' . number_format($request->valor_alvo, 2, ',', '.') : '';
                $dataFormatada = $request->data_alerta ? Carbon::parse($request->data_alerta)->format('d/m/Y') : '';
                $mensagem = $mensagem ?: "Meta: {$alvo}" . ($dataFormatada ? " - Prazo: {$dataFormatada}" : '');
                break;

            default:
                $mensagem = $mensagem ?: 'Lembrete criado';
        }

        Alerta::create([
            'titulo' => $request->titulo,
            'mensagem' => $mensagem,
            'tipo' => $request->tipo,
            'data_alerta' => $request->data_alerta ? Carbon::parse($request->data_alerta) : Carbon::now(),
            'lido' => false,
            'ativo' => true,
        ]);

        return redirect()->route('alertas.index')
            ->with('success', 'Alerta criado com sucesso!');
    }

    private function gerarAlertasAutomaticos()
    {
        $hoje = Carbon::today();
        $proximosDias = Carbon::today()->addDays(7);

        // Alertas de despesas recorrentes proximas do vencimento
        $despesasRecorrentes = Despesa::todos()->where('recorrente', true)
            ->where('ativo', true)
            ->whereNotNull('dia_vencimento')
            ->get();

        foreach ($despesasRecorrentes as $despesa) {
            $diaVencimento = $despesa->dia_vencimento;
            // Dia 31 num mês de 30 dias vence no dia 30 (não no dia 1º do mês seguinte).
            $dataVencimento = Carbon::today()->day(min($diaVencimento, Carbon::today()->daysInMonth));

            if ($dataVencimento->lt(Carbon::today())) {
                $proximoMes = Carbon::today()->startOfMonth()->addMonthNoOverflow();
                $dataVencimento = $proximoMes->day(min($diaVencimento, $proximoMes->daysInMonth));
            }

            if ($dataVencimento->between($hoje, $proximosDias)) {
                // Verificar se ja existe alerta para esta despesa neste mes
                $alertaExistente = Alerta::where('referencia_tipo', 'despesa')
                    ->where('referencia_id', $despesa->_id)
                    ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Vencimento Proximo',
                        'mensagem' => "A despesa '{$despesa->descricao}' vence em " . $dataVencimento->format('d/m'),
                        'tipo' => 'vencimento',
                        'data_alerta' => $dataVencimento,
                        'referencia_tipo' => 'despesa',
                        'referencia_id' => $despesa->_id,
                    ]);
                }
            }
        }

        // Alertas de metas proximas do vencimento ou ultrapassadas
        $metas = Meta::where('ativo', true)->get();

        foreach ($metas as $meta) {
            if ($meta->tipo === 'limite_gasto' && $meta->valor_atual > $meta->valor_alvo) {
                $alertaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'limite')
                    ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Limite Ultrapassado',
                        'mensagem' => "A meta '{$meta->titulo}' ultrapassou o limite! Atual: R$ " . number_format($meta->valor_atual, 2, ',', '.'),
                        'tipo' => 'limite',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }

            if ($meta->dias_restantes !== null && $meta->dias_restantes <= 7 && $meta->dias_restantes > 0) {
                $alertaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'meta')
                    ->where('data_alerta', '>=', Carbon::now()->subDays(7))
                    ->first();

                if (!$alertaExistente) {
                    Alerta::create([
                        'titulo' => 'Meta Proxima do Prazo',
                        'mensagem' => "A meta '{$meta->titulo}' vence em {$meta->dias_restantes} dias!",
                        'tipo' => 'meta',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }

            // Conquista: meta concluida (100%)
            if ($meta->progresso >= 100) {
                $conquistaExistente = Alerta::where('referencia_tipo', 'meta')
                    ->where('referencia_id', $meta->_id)
                    ->where('tipo', 'conquista')
                    ->first();

                if (!$conquistaExistente) {
                    Alerta::create([
                        'titulo' => 'Meta Concluida!',
                        'mensagem' => "Voce concluiu a meta '{$meta->titulo}'!",
                        'tipo' => 'conquista',
                        'data_alerta' => Carbon::now(),
                        'referencia_tipo' => 'meta',
                        'referencia_id' => $meta->_id,
                    ]);
                }
            }
        }

        // Conquista: grupo de parcelas totalmente quitado
        $gruposParcelados = Despesa::where('parcelado', true)
            ->whereNotNull('grupo_parcela_id')
            ->get()
            ->groupBy('grupo_parcela_id');

        foreach ($gruposParcelados as $grupoId => $parcelas) {
            $temParcelaFutura = $parcelas->contains(fn ($p) => $p->data && $p->data->gt($hoje));

            if ($temParcelaFutura) {
                continue;
            }

            $conquistaExistente = Alerta::where('referencia_tipo', 'despesa_grupo')
                ->where('referencia_id', $grupoId)
                ->where('tipo', 'conquista')
                ->first();

            if (!$conquistaExistente) {
                $primeira = $parcelas->first();
                Alerta::create([
                    'titulo' => 'Divida Quitada!',
                    'mensagem' => "Voce quitou todas as parcelas de '{$primeira->descricao}'!",
                    'tipo' => 'conquista',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'despesa_grupo',
                    'referencia_id' => $grupoId,
                ]);
            }
        }

        // Alertas de orcamento mensal por categoria ultrapassado
        $orcamentos = (new OrcamentoService())->progressoPorCategoria();

        foreach ($orcamentos as $item) {
            if ($item['status'] !== 'excedido') {
                continue;
            }

            $categoria = Categoria::where('nome', $item['categoria'])->first();

            if (!$categoria) {
                continue;
            }

            $alertaExistente = Alerta::where('referencia_tipo', 'categoria')
                ->where('referencia_id', $categoria->_id)
                ->where('tipo', 'limite')
                ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                ->first();

            if (!$alertaExistente) {
                Alerta::create([
                    'titulo' => 'Orcamento Ultrapassado',
                    'mensagem' => "A categoria '{$categoria->nome}' ultrapassou o orcamento mensal! Gasto: R$ "
                        . number_format($item['gasto'], 2, ',', '.') . ' de R$ ' . number_format($item['orcamento'], 2, ',', '.'),
                    'tipo' => 'limite',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'categoria',
                    'referencia_id' => $categoria->_id,
                ]);
            }
        }

        // Alerta informativo: assinaturas/recorrentes comprometendo a renda mensal
        $assinaturasService = new AssinaturasService();
        $totalRecorrentes = $assinaturasService->totalMensal();
        $rendaMensal = Receita::whereBetween('data', [$hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth()])->sum('valor');
        $percentualRecorrentes = AssinaturasService::percentualDaRenda($totalRecorrentes, $rendaMensal);

        if (AssinaturasService::comprometida($percentualRecorrentes)) {
            $alertaExistente = Alerta::where('referencia_tipo', 'assinaturas')
                ->where('tipo', 'info')
                ->where('data_alerta', '>=', Carbon::now()->startOfMonth())
                ->first();

            if (!$alertaExistente) {
                Alerta::create([
                    'titulo' => 'Assinaturas Comprometendo a Renda',
                    'mensagem' => "Suas despesas recorrentes somam R$ " . number_format($totalRecorrentes, 2, ',', '.')
                        . " ({$percentualRecorrentes}% da sua renda este mes). Vale revisar suas assinaturas.",
                    'tipo' => 'info',
                    'data_alerta' => Carbon::now(),
                    'referencia_tipo' => 'assinaturas',
                    'referencia_id' => null,
                ]);
            }
        }
    }

    public function marcarAlertaLido(string $id)
    {
        $alerta = Alerta::findOrFail($id);
        $alerta->lido = true;
        $alerta->save();

        return redirect()->back()
            ->with('success', 'Alerta marcado como lido!');
    }

    public function marcarTodosAlertasLidos()
    {
        Alerta::where('lido', false)->update(['lido' => true]);

        return redirect()->back()
            ->with('success', 'Todos os alertas foram marcados como lidos!');
    }

    public function destroyAlerta(string $id)
    {
        $alerta = Alerta::findOrFail($id);
        $alerta->delete();

        return redirect()->back()
            ->with('success', 'Alerta removido com sucesso!');
    }

    // ==================== API PARA DASHBOARD ====================

    public function getAlertasNaoLidos()
    {
        $alertas = Alerta::naoLidos()->orderBy('data_alerta', 'desc')->take(5)->get();
        $count = Alerta::naoLidos()->count();

        return response()->json([
            'alertas' => $alertas,
            'count' => $count,
        ]);
    }

    public function getCategoriasJson()
    {
        $categorias = Categoria::ativas()->orderBy('nome')->get();
        return response()->json($categorias);
    }

    // ==================== LOGS DE AUDITORIA ====================

    public function logs(Request $request)
    {
        $query = AuditLog::orderBy('created_at', 'desc');

        // Filtros
        if ($request->filled('model')) {
            $query->where('model_type', 'like', '%' . $request->input('model') . '%');
        }
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }
        if ($request->filled('data_inicio')) {
            $query->where('created_at', '>=', Carbon::parse($request->input('data_inicio'))->startOfDay());
        }
        if ($request->filled('data_fim')) {
            $query->where('created_at', '<=', Carbon::parse($request->input('data_fim'))->endOfDay());
        }

        // Paginacao manual para MongoDB
        $perPage = 25;
        $page = $request->input('page', 1);
        $allLogs = $query->get();
        $total = $allLogs->count();
        $logs = new LengthAwarePaginator(
            $allLogs->forPage($page, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Estatisticas
        $estatisticas = [
            'total' => AuditLog::count(),
            'hoje' => AuditLog::where('created_at', '>=', Carbon::today())->count(),
            'creates' => AuditLog::where('action', 'create')->count(),
            'updates' => AuditLog::where('action', 'update')->count(),
            'deletes' => AuditLog::where('action', 'delete')->count(),
        ];

        return view('configuracoes.logs', compact('logs', 'estatisticas'));
    }

    public function showLog(string $id)
    {
        $log = AuditLog::findOrFail($id);
        return response()->json($log);
    }

    public function limparLogs(Request $request)
    {
        $validated = $request->validate([
            'dias' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);
        $diasManter = (int) ($validated['dias'] ?? 30);
        $dataLimite = Carbon::now()->subDays($diasManter);

        $count = AuditLog::where('created_at', '<', $dataLimite)->delete();

        return redirect()->route('logs.index')
            ->with('success', "{$count} logs antigos foram removidos!");
    }
}
