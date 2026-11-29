@extends('layouts.app')

@section('page-title', 'Metas')

@section('page-actions')
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalMeta">
        <i class="bi bi-plus-lg"></i> <span class="d-none d-sm-inline">Meta</span>
    </button>
@endsection

@section('content')
    <!-- Resumo -->
    @php
        $metasAtivas = $metas->where('ativo', true);
        $concluidas = $metasAtivas->filter(fn($m) => $m->progresso >= 100)->count();
        $emAndamento = $metasAtivas->filter(fn($m) => $m->progresso < 100 && $m->data_fim && !$m->vencida)->count();
        $vencidas = $metasAtivas->filter(fn($m) => $m->progresso < 100 && $m->vencida)->count();
    @endphp
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap gap-4 justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon b"><i class="bi bi-bullseye" aria-hidden="true"></i></div>
                        <div>
                            <div class="stat-label">Total de metas</div>
                            <div class="stat-value">{{ $metasAtivas->count() }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon g"><i class="bi bi-check-circle" aria-hidden="true"></i></div>
                        <div>
                            <div class="stat-label">Concluídas</div>
                            <div class="stat-value valor-positivo">{{ $concluidas }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon p"><i class="bi bi-hourglass-split" aria-hidden="true"></i></div>
                        <div>
                            <div class="stat-label">Em andamento</div>
                            <div class="stat-value">{{ $emAndamento }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon r"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></div>
                        <div>
                            <div class="stat-label">Vencidas</div>
                            <div class="stat-value {{ $vencidas > 0 ? 'valor-negativo' : '' }}">{{ $vencidas }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($reservaEmergencia['gasto_mensal_medio'] > 0)
    <!-- Reserva de Emergencia -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="visivel card border-atencao">
                <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 py-3">
                    <div>
                        <h6 class="mb-1"><i class="bi bi-umbrella valor-atencao" aria-hidden="true"></i> Reserva de Emergência Recomendada</h6>
                        <small class="text-muted">Baseado na média de gastos dos últimos meses (R$ {{ number_format($reservaEmergencia['gasto_mensal_medio'], 2, ',', '.') }}/mês)</small>
                    </div>
                    <div class="text-md-end">
                        <span class="valor-atencao fw-bold">
                            R$ {{ number_format($reservaEmergencia['minimo'], 2, ',', '.') }} — R$ {{ number_format($reservaEmergencia['ideal'], 2, ',', '.') }}
                        </span>
                        <div class="small text-muted">3x a 6x seus gastos mensais</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Lista de Metas -->
    <div class="row">
        @forelse($metas as $meta)
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="visivel card h-100">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center
                        @if($meta->status === 'concluida') bg-success
                        @elseif($meta->status === 'vencida') bg-danger
                        @elseif($meta->status === 'urgente') bg-warning
                        @else bg-primary @endif">
                        <span class="text-white small">
                            @if($meta->tipo === 'economia')
                                <i class="bi bi-piggy-bank"></i> Economia
                            @elseif($meta->tipo === 'limite_gasto')
                                <i class="bi bi-shield-exclamation"></i> Limite
                            @else
                                <i class="bi bi-graph-up-arrow"></i> Receita
                            @endif
                        </span>
                        <span class="badge bg-light text-dark">
                            @if($meta->status === 'concluida')
                                <i class="bi bi-check"></i> Concluida
                            @elseif($meta->status === 'vencida')
                                <i class="bi bi-x"></i> Vencida
                            @elseif($meta->status === 'urgente')
                                <i class="bi bi-clock"></i> {{ $meta->dias_restantes }}d
                            @else
                                <i class="bi bi-calendar"></i> {{ $meta->dias_restantes }}d
                            @endif
                        </span>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title text-white fw-bold">{{ $meta->titulo }}</h5>
                        @if($meta->descricao)
                            <p class="card-text text-light small opacity-75">{{ $meta->descricao }}</p>
                        @endif

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-white">Progresso</span>
                                <span class="fw-bold {{ $meta->progresso >= 100 ? 'valor-positivo' : 'text-white' }}">
                                    {{ number_format($meta->progresso, 1) }}%
                                </span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                @php
                                    $corBarra = $meta->tipo === 'limite_gasto'
                                        ? ($meta->progresso > 100 ? 'bg-danger' : ($meta->progresso > 80 ? 'bg-warning' : 'bg-success'))
                                        : ($meta->progresso >= 100 ? 'bg-success' : 'bg-primary');
                                @endphp
                                <div class="progress-bar {{ $corBarra }}" style="width: {{ min(100, $meta->progresso) }}%"></div>
                            </div>
                        </div>

                        <div class="row text-center small mb-3">
                            <div class="col-6">
                                <span class="text-white-50 d-block">{{ $meta->por_aportes ? 'Por aportes' : 'Pelos lançamentos' }}</span>
                                <strong class="fs-compacto fs-6 {{ $meta->por_aportes ? 'valor-positivo' : 'text-white' }}">
                                    R$ {{ number_format($meta->valor_total, 2, ',', '.') }}
                                </strong>
                            </div>
                            <div class="col-6">
                                <span class="text-white-50 d-block">Meta</span>
                                <strong class="fs-compacto fs-6 text-white">R$ {{ number_format($meta->valor_alvo, 2, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="mt-auto">
                            @if($meta->categoria)
                                <div class="mb-2">
                                    <span class="badge bg-secondary"><i class="bi bi-tag"></i> {{ $meta->categoria }}</span>
                                </div>
                            @endif

                            <div class="small text-white-50">
                                <i class="bi bi-calendar-range"></i>
                                {{ $meta->data_inicio ? $meta->data_inicio->format('d/m/Y') : '-' }} -
                                {{ $meta->data_fim ? $meta->data_fim->format('d/m/Y') : '-' }}
                            </div>
                        </div>
                    </div>
                    <div class="card-footer py-2 d-flex justify-content-between align-items-center gap-1">
                        @if($meta->por_aportes)
                            <button type="button" class="btn btn-success btn-sm"
                                onclick="abrirModalContribuir('{{ $meta->_id }}', '{{ addslashes($meta->titulo) }}', {{ $meta->valor_alvo }}, {{ $meta->valor_total }})">
                                <i class="bi bi-plus-circle"></i> Adicionar Valor
                            </button>
                        @else
                            <span class="small text-white-50"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Atualiza sozinha</span>
                        @endif
                        <div class="d-flex gap-1">
                            @if($meta->por_aportes)
                                <button type="button" class="btn btn-outline-info btn-sm"
                                    onclick="abrirModalAportes('{{ $meta->_id }}', '{{ addslashes($meta->titulo) }}', {{ json_encode($meta->contribuicoes ?? []) }})"
                                    title="Ver aportes" aria-label="Ver aportes">
                                    <i class="bi bi-list-ul"></i>
                                </button>
                            @endif
                            <button type="button" class="btn btn-outline-warning btn-sm"
                                onclick="editarMeta('{{ $meta->_id }}', '{{ addslashes($meta->titulo) }}', '{{ addslashes($meta->descricao ?? '') }}', '{{ $meta->valor_alvo }}', '{{ $meta->data_inicio ? $meta->data_inicio->format('Y-m-d') : '' }}', '{{ $meta->data_fim ? $meta->data_fim->format('Y-m-d') : '' }}', '{{ addslashes($meta->categoria ?? '') }}', '{{ $meta->tipo }}', '{{ $meta->fonte }}')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('metas.destroy', $meta->_id) }}" method="POST" class="d-inline" data-confirm="Excluir meta?" data-confirm-item="{{ $meta->titulo }}" data-confirm-detalhe="Os aportes registrados nesta meta também serão removidos. Esta ação não pode ser desfeita.">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="visivel card">
                    <div class="empty-state">
                        <i class="bi bi-bullseye" aria-hidden="true"></i>
                        <p class="mb-3">Nenhuma meta cadastrada</p>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalMeta">
                            <i class="bi bi-plus-lg"></i> Criar Primeira Meta
                        </button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Modal Adicionar Valor / Contribuicao -->
    <div class="modal fade" id="modalContribuir" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header py-2" style="background:linear-gradient(135deg,rgba(var(--rgb-receita),0.25),rgba(var(--rgb-fundo),0.9));">
                    <h6 class="modal-title text-white"><i class="bi bi-plus-circle"></i> Adicionar Valor à Meta</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formContribuir" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted small mb-3" id="labelMetaContribuir"></p>
                        <div class="alert alert-info mb-3" id="infoFaltaMeta" style="display:none;">
                            <i class="bi bi-bullseye"></i> Faltam: <strong id="textoFaltaMeta"></strong>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small">Valor *</label>
                                <div class="input-group">
                                    <span class="input-group-text prefixo-campo">R$</span>
                                    <input type="number" name="valor" id="valorContribuicao" class="form-control" placeholder="0,00" step="0.01" min="0.01" required>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small">Data *</label>
                                <input type="date" name="data" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Descrição (opcional)</label>
                                <input type="text" name="descricao" class="form-control" placeholder="Ex: Aporte mensal, Bônus..." maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Adicionar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ver Aportes -->
    <div class="modal fade" id="modalAportes" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header py-2" style="background:linear-gradient(135deg,rgba(var(--rgb-destaque),0.25),rgba(var(--rgb-fundo),0.9));">
                    <h6 class="modal-title text-white"><i class="bi bi-list-ul"></i> Aportes da Meta</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6 class="text-muted mb-3" id="labelMetaAportes"></h6>
                    <div id="listaAportes"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nova/Editar Meta -->
    <div class="modal fade" id="modalMeta" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary py-2">
                    <h6 class="modal-title text-white" id="modalMetaTitle"><i class="bi bi-bullseye"></i> Nova Meta</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formMeta" method="POST" action="{{ route('metas.store') }}">
                    @csrf
                    <div id="metaMethodField"></div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small">Titulo *</label>
                            <input type="text" name="titulo" id="metaTitulo" class="form-control" required placeholder="Ex: Economizar para viagem">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Descrição</label>
                            <textarea name="descricao" id="metaDescricao" class="form-control" rows="2" placeholder="Opcional"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-12 col-sm-6 mb-3">
                                <label class="form-label small">Tipo *</label>
                                <select name="tipo" id="metaTipo" class="form-select" required>
                                    <option value="economia">Economia (Poupar)</option>
                                    <option value="limite_gasto">Limite de Gasto</option>
                                    <option value="receita">Meta de Receita</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3 order-sm-last">
                                <label class="form-label small" for="metaFonte">Como acompanhar *</label>
                                <select name="fonte" id="metaFonte" class="form-select" aria-describedby="metaFonteAjuda">
                                    <option value="automatica">Pelos lançamentos (atualiza sozinha)</option>
                                    <option value="aportes">Por aportes (eu informo cada valor)</option>
                                </select>
                                <div id="metaFonteAjuda" class="form-text">Só uma das duas conta, para o mesmo dinheiro não ser somado duas vezes. Limite de gasto é sempre pelos lançamentos.</div>
                            </div>
                            <div class="col-12 col-sm-6 mb-3">
                                <label class="form-label small">Valor Alvo (R$) *</label>
                                <input type="number" name="valor_alvo" id="metaValorAlvo" class="form-control" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-sm-6 mb-3">
                                <label class="form-label small">Data Início *</label>
                                <input type="date" name="data_inicio" id="metaDataInicio" class="form-control" required>
                            </div>
                            <div class="col-12 col-sm-6 mb-3">
                                <label class="form-label small">Data Fim *</label>
                                <input type="date" name="data_fim" id="metaDataFim" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Categoria (para filtrar)</label>
                            <input type="text" name="categoria" id="metaCategoria" class="form-control" placeholder="Opcional - Ex: Alimentação">
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg"></i> Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Definir datas padrao
    document.addEventListener('DOMContentLoaded', function() {
        const hoje = new Date();
        const inicioMes = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
        const fimMes = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0);

        document.getElementById('metaDataInicio').value = inicioMes.toISOString().split('T')[0];
        document.getElementById('metaDataFim').value = fimMes.toISOString().split('T')[0];
    });

    function abrirModalContribuir(metaId, titulo, valorAlvo, valorAtual) {
        document.getElementById('formContribuir').action = '/metas/' + metaId + '/contribuicoes';
        document.getElementById('labelMetaContribuir').textContent = 'Meta: ' + titulo;

        const falta = Math.max(0, valorAlvo - valorAtual);
        if (falta > 0) {
            document.getElementById('infoFaltaMeta').style.display = 'block';
            document.getElementById('textoFaltaMeta').textContent = 'R$ ' + falta.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('valorContribuicao').value = falta.toFixed(2);
        } else {
            document.getElementById('infoFaltaMeta').style.display = 'none';
            document.getElementById('valorContribuicao').value = '';
        }

        new bootstrap.Modal(document.getElementById('modalContribuir')).show();
    }

    function abrirModalAportes(metaId, titulo, aportes) {
        document.getElementById('labelMetaAportes').textContent = titulo;

        let html = '';
        if (!aportes || aportes.length === 0) {
            html = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><p class="mt-2">Nenhum aporte registrado.</p></div>';
        } else {
            const sorted = [...aportes].sort((a, b) => new Date(b.data) - new Date(a.data));
            html = '<div class="table-responsive"><table class="table table-hover">';
            html += '<thead><tr><th>Data</th><th>Valor</th><th>Descrição</th><th></th></tr></thead><tbody>';
            sorted.forEach(c => {
                const data = c.data ? new Date(c.data + 'T00:00:00').toLocaleDateString('pt-BR') : '-';
                const valor = parseFloat(c.valor || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                html += `<tr>
                    <td>${data}</td>
                    <td class="valor-positivo">R$ ${valor}</td>
                    <td>${c.descricao || '-'}</td>
                    <td>
                        <form action="/metas/${metaId}/contribuicoes/${c.id}" method="POST"
                              data-confirm="Remover aporte?" data-confirm-item="R$ ${valor} · ${data}" data-confirm-botao="Remover">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" aria-label="Remover aporte de R$ ${valor}">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </td>
                </tr>`;
            });
            html += '</tbody></table></div>';
            const total = aportes.reduce((s, c) => s + parseFloat(c.valor || 0), 0);
            html += `<div class="text-end mt-2"><strong class="valor-positivo">Total em aportes: R$ ${total.toLocaleString('pt-BR', {minimumFractionDigits:2, maximumFractionDigits:2})}</strong></div>`;
        }

        document.getElementById('listaAportes').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalAportes')).show();
    }

    function editarMeta(id, titulo, descricao, valorAlvo, dataInicio, dataFim, categoria, tipo, fonte) {
        document.getElementById('modalMetaTitle').innerHTML = '<i class="bi bi-pencil"></i> Editar Meta';
        document.getElementById('formMeta').action = '/metas/' + id;
        document.getElementById('metaMethodField').innerHTML = '@method("PUT")';

        document.getElementById('metaTitulo').value = titulo;
        document.getElementById('metaDescricao').value = descricao;
        document.getElementById('metaValorAlvo').value = valorAlvo;
        document.getElementById('metaDataInicio').value = dataInicio;
        document.getElementById('metaDataFim').value = dataFim;
        document.getElementById('metaCategoria').value = categoria;
        document.getElementById('metaTipo').value = tipo;
        document.getElementById('metaFonte').value = fonte || 'automatica';
        ajustarFonteMeta();

        new bootstrap.Modal(document.getElementById('modalMeta')).show();
    }

    // Limite de gasto só pode ser pelos lançamentos
    function ajustarFonteMeta() {
        const limite = document.getElementById('metaTipo').value === 'limite_gasto';
        const fonte = document.getElementById('metaFonte');
        if (limite) fonte.value = 'automatica';
        fonte.disabled = limite;
    }
    document.getElementById('metaTipo').addEventListener('change', ajustarFonteMeta);

    // Resetar modal ao fechar
    document.getElementById('modalMeta').addEventListener('hidden.bs.modal', function() {
        document.getElementById('modalMetaTitle').innerHTML = '<i class="bi bi-bullseye"></i> Nova Meta';
        document.getElementById('formMeta').action = '{{ route("metas.store") }}';
        document.getElementById('metaMethodField').innerHTML = '';

        const hoje = new Date();
        const inicioMes = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
        const fimMes = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0);

        document.getElementById('metaDataInicio').value = inicioMes.toISOString().split('T')[0];
        document.getElementById('metaDataFim').value = fimMes.toISOString().split('T')[0];
        document.getElementById('metaTitulo').value = '';
        document.getElementById('metaDescricao').value = '';
        document.getElementById('metaValorAlvo').value = '';
        document.getElementById('metaCategoria').value = '';
        document.getElementById('metaTipo').value = 'economia';
    });
</script>
@endsection
