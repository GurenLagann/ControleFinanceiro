@extends('layouts.app')

@section('page-title', 'Dívidas')

@section('page-actions')
    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalNovaDivida">
        <i class="bi bi-plus-lg"></i> <span class="d-none d-sm-inline">Nova Dívida</span>
    </button>
@endsection

@section('content')

{{-- Resumo: dívida em destaque + estatísticas --}}
<div class="row mb-4 g-3 align-items-stretch">
    <div class="col-12 col-lg-7">
        <div class="card hero-card h-100" style="border-left-color:#ff4757;">
            <div class="hero-top">
                <div>
                    <div class="hero-label"><i class="bi bi-exclamation-circle" style="color:#ff4757;" aria-hidden="true"></i> Total devido</div>
                    <div class="hero-value card-title valor-negativo" data-value="{{ $totalDevido }}">R$ {{ number_format($totalDevido, 2, ',', '.') }}</div>
                    @if($totalEmAtraso > 0)
                    <div class="hero-trend valor-atencao"><i class="bi bi-clock" aria-hidden="true"></i> R$ {{ number_format($totalEmAtraso, 2, ',', '.') }} em atraso</div>
                    @endif
                </div>
            </div>
            <div class="hero-actions">
                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalNovaDivida">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Nova Dívida
                </button>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card stat-list-card h-100">
            <div class="stat-row">
                <div class="stat-icon p"><i class="bi bi-credit-card" aria-hidden="true"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total de dívidas</div>
                    <div class="stat-value card-title">{{ $totalDividas }}</div>
                </div>
            </div>
            <div class="stat-row">
                <div class="stat-icon g"><i class="bi bi-check-circle" aria-hidden="true"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total pago</div>
                    <div class="stat-value card-title valor-positivo" data-value="{{ $totalPago }}">R$ {{ number_format($totalPago, 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-row">
                <div class="stat-icon r"><i class="bi bi-clock" aria-hidden="true"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Em atraso</div>
                    <div class="stat-value card-title {{ $totalEmAtraso > 0 ? 'valor-atencao' : '' }}" data-value="{{ $totalEmAtraso }}">R$ {{ number_format($totalEmAtraso, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Plano de Quitacao --}}
@if(count($planoQuitacao['snowball']) > 1)
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card h-100" style="opacity: 1 !important;">
            <div class="card-header bg-light py-2">
                <i class="bi bi-snow2" aria-hidden="true"></i> Estratégia Bola de Neve (Snowball)
                <div class="small text-muted fw-normal">Quite primeiro a menor dívida — motivação rápida</div>
            </div>
            <div class="card-body p-0">
                <ol class="list-group list-group-numbered list-group-flush">
                    @foreach($planoQuitacao['snowball'] as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center" style="background: transparent;">
                        <span>{{ $item['descricao'] }}</span>
                        <span class="valor-negativo">R$ {{ number_format($item['valor_restante'], 2, ',', '.') }}</span>
                    </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card h-100" style="opacity: 1 !important;">
            <div class="card-header bg-light py-2">
                <i class="bi bi-graph-down-arrow" aria-hidden="true"></i> Estratégia Avalanche
                <div class="small text-muted fw-normal">Quite primeiro o maior juros — menos juros pago no total</div>
            </div>
            <div class="card-body p-0">
                <ol class="list-group list-group-numbered list-group-flush">
                    @foreach($planoQuitacao['avalanche'] as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center" style="background: transparent;">
                        <span>
                            {{ $item['descricao'] }}
                            @if($item['taxa_juros_mensal'])
                                <span class="badge bg-secondary">{{ number_format($item['taxa_juros_mensal'], 2, ',', '.') }}% a.m.</span>
                            @endif
                        </span>
                        <span class="valor-negativo">R$ {{ number_format($item['valor_restante'], 2, ',', '.') }}</span>
                    </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Lista de Dividas --}}
@if($dividas->isEmpty())
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="empty-state">
                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                    <p class="mb-3">Nenhuma dívida cadastrada.</p>
                    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalNovaDivida">
                        <i class="bi bi-plus-lg"></i> Cadastrar Dívida
                    </button>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($dividas as $divida)
        @php
            $pagamentos = $divida->pagamentos ?? [];
            $valorPago = $divida->valor_pago_calc ?? collect($pagamentos)->sum('valor');
            $valorRestante = $divida->valor_restante_calc ?? max(0, $divida->valor_total - $valorPago);
            $percentual = $divida->percentual_calc ?? ($divida->valor_total > 0 ? min(100, round(($valorPago / $divida->valor_total) * 100, 1)) : 0);

            $statusColor = match($divida->status) {
                'quitada'   => '#00ff88',
                'em_atraso' => '#ffc107',
                default     => '#3742fa',
            };
            $statusLabel = match($divida->status) {
                'quitada'   => 'Quitada',
                'em_atraso' => 'Em Atraso',
                default     => 'Ativa',
            };
            $statusBg = match($divida->status) {
                'quitada'   => 'rgba(0,255,136,0.15)',
                'em_atraso' => 'rgba(255,193,7,0.15)',
                default     => 'rgba(55,66,250,0.15)',
            };
            $barColor = match($divida->status) {
                'quitada'   => 'bg-success',
                'em_atraso' => 'bg-warning',
                default     => 'bg-primary',
            };
        @endphp
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100" style="border-left: 4px solid {{ $statusColor }};">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="flex-grow-1 me-2">
                            <h6 class="mb-0 fw-bold">{{ $divida->descricao }}</h6>
                            @if($divida->credor)
                                <small class="text-muted"><i class="bi bi-person"></i> {{ $divida->credor }}</small>
                            @endif
                        </div>
                        <span class="badge rounded-pill" style="background:{{ $statusBg }}; color:{{ $statusColor }}; border: 1px solid {{ $statusColor }}40;">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    {{-- Categoria --}}
                    @if($divida->categoria)
                        <div class="mb-2">
                            <span class="badge" style="background:rgba(255,255,255,0.08); color:#aaa;">
                                <i class="bi bi-tag"></i> {{ $divida->categoria }}
                            </span>
                        </div>
                    @endif

                    {{-- Valores --}}
                    <div class="row g-2 mb-3">
                        <div class="col-4 text-center">
                            <div class="small text-muted">Total</div>
                            <div class="fw-bold valor-negativo" style="font-size:0.9rem;">
                                R$ {{ number_format($divida->valor_total, 2, ',', '.') }}
                            </div>
                        </div>
                        <div class="col-4 text-center">
                            <div class="small text-muted">Pago</div>
                            <div class="fw-bold valor-positivo" style="font-size:0.9rem;">
                                R$ {{ number_format($valorPago, 2, ',', '.') }}
                            </div>
                        </div>
                        <div class="col-4 text-center">
                            <div class="small text-muted">Restante</div>
                            <div class="fw-bold" style="font-size:0.9rem; color:{{ $statusColor }};">
                                R$ {{ number_format($valorRestante, 2, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    {{-- Progress Bar --}}
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-muted">Progresso</small>
                            <small style="color:{{ $statusColor }};">{{ $percentual }}%</small>
                        </div>
                        <div class="progress" style="height:8px;">
                            <div class="progress-bar {{ $barColor }}" role="progressbar"
                                 style="width:{{ $percentual }}%; background: linear-gradient(90deg, {{ $statusColor }}99, {{ $statusColor }}) !important;"
                                 aria-valuenow="{{ $percentual }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    {{-- Datas --}}
                    <div class="d-flex gap-3 mb-3">
                        @if($divida->data_inicio)
                            <small class="text-muted">
                                <i class="bi bi-calendar-plus"></i>
                                {{ \Carbon\Carbon::parse($divida->data_inicio)->format('d/m/Y') }}
                            </small>
                        @endif
                        @if($divida->data_vencimento)
                            <small class="{{ $divida->status === 'em_atraso' ? 'valor-atencao' : 'text-muted' }}">
                                <i class="bi bi-calendar-x"></i>
                                Vence: {{ \Carbon\Carbon::parse($divida->data_vencimento)->format('d/m/Y') }}
                            </small>
                        @endif
                    </div>

                    {{-- Pagamentos count --}}
                    <div class="mb-3">
                        <small class="text-muted">
                            <i class="bi bi-receipt"></i>
                            {{ count($pagamentos) }} pagamento(s) registrado(s)
                        </small>
                    </div>

                    {{-- Acoes --}}
                    <div class="d-flex gap-2 flex-wrap">
                        @if($divida->status !== 'quitada')
                            <button class="btn btn-sm btn-success"
                                    onclick="abrirModalPagamento('{{ $divida->_id }}', '{{ addslashes($divida->descricao) }}', {{ $valorRestante }})"
                                    title="Registrar Pagamento">
                                <i class="bi bi-cash-coin"></i> Pagar
                            </button>
                        @endif
                        <button class="btn btn-sm btn-outline-warning"
                                onclick="abrirModalPagamentos('{{ $divida->_id }}', '{{ addslashes($divida->descricao) }}', {{ json_encode($pagamentos) }})"
                                aria-label="Ver pagamentos de {{ $divida->descricao }}">
                            <i class="bi bi-list-ul" aria-hidden="true"></i> Pagamentos
                        </button>
                        <button class="btn btn-sm btn-outline-secondary btn-icon"
                                onclick="abrirModalEditar(
                                    '{{ $divida->_id }}',
                                    '{{ addslashes($divida->descricao) }}',
                                    '{{ addslashes($divida->credor ?? '') }}',
                                    {{ $divida->valor_total }},
                                    '{{ $divida->data_inicio ? \Carbon\Carbon::parse($divida->data_inicio)->format('Y-m-d') : '' }}',
                                    '{{ $divida->data_vencimento ? \Carbon\Carbon::parse($divida->data_vencimento)->format('Y-m-d') : '' }}',
                                    '{{ addslashes($divida->categoria ?? '') }}',
                                    '{{ addslashes($divida->observacoes ?? '') }}',
                                    '{{ $divida->taxa_juros_mensal ?? '' }}'
                                )"
                                aria-label="Editar dívida {{ $divida->descricao }}">
                            <i class="bi bi-pencil" aria-hidden="true"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger btn-icon"
                                onclick="confirmarExclusao('{{ $divida->_id }}', '{{ addslashes($divida->descricao) }}')"
                                aria-label="Excluir dívida {{ $divida->descricao }}">
                            <i class="bi bi-trash" aria-hidden="true"></i>
                        </button>
                    </div>

                    {{-- Observacoes --}}
                    @if($divida->observacoes)
                        <div class="mt-2 p-2 rounded" style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.06);">
                            <small class="text-muted"><i class="bi bi-info-circle"></i> {{ $divida->observacoes }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif

{{-- ===== MODAL NOVA DIVIDA ===== --}}
<div class="modal fade" id="modalNovaDivida" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down modal-dialog-scrollable">
        <div class="modal-content">
            <form action="{{ route('dividas.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-credit-card me-2 valor-atencao" aria-hidden="true"></i>Nova Dívida</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="divDescricao">Descrição *</label>
                            <input type="text" id="divDescricao" name="descricao" class="form-control" placeholder="Ex: Financiamento do carro" required maxlength="255">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="divCredor">Credor</label>
                            <input type="text" id="divCredor" name="credor" class="form-control" placeholder="Ex: Banco Itaú" maxlength="255">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="divValorTotal">Valor Total *</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:rgba(20,20,35,0.8);color:#aaa;border-color:rgba(255,255,255,0.08);">R$</span>
                                <input type="number" id="divValorTotal" name="valor_total" class="form-control" placeholder="0,00" step="0.01" min="0.01" inputmode="decimal" required>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="divDataInicio">Data de Início *</label>
                            <input type="date" id="divDataInicio" name="data_inicio" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="divDataVencimento">Data de Vencimento</label>
                            <input type="date" id="divDataVencimento" name="data_vencimento" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="divCategoria">Categoria</label>
                            <input type="text" id="divCategoria" name="categoria" class="form-control" list="listaCategoriasDivida" placeholder="Selecione ou digite" maxlength="100">
                            <datalist id="listaCategoriasDivida">
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->nome }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="divObservacoes">Observações</label>
                            <input type="text" id="divObservacoes" name="observacoes" class="form-control" placeholder="Notas adicionais..." maxlength="500">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="divTaxaJuros">Taxa de Juros Mensal (%) <span class="text-muted">— opcional</span></label>
                            <input type="number" id="divTaxaJuros" name="taxa_juros_mensal" class="form-control" placeholder="Ex: 2.5" step="0.01" min="0" inputmode="decimal">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-plus-lg"></i> Cadastrar Dívida
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== MODAL REGISTRAR PAGAMENTO ===== --}}
<div class="modal fade" id="modalPagamento" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="formPagamento" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-cash-coin me-2 valor-positivo" aria-hidden="true"></i>Registrar Pagamento</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3" id="labelDividaPagamento"></p>
                    <div class="alert alert-info mb-3" id="infoRestante" style="display:none;">
                        <i class="bi bi-info-circle"></i> Valor restante: <strong id="textoRestante"></strong>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="valorPagamento">Valor do Pagamento *</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:rgba(20,20,35,0.8);color:#aaa;border-color:rgba(255,255,255,0.08);">R$</span>
                                <input type="number" name="valor" id="valorPagamento" class="form-control" placeholder="0,00" step="0.01" min="0.01" inputmode="decimal" required>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="pagData">Data do Pagamento *</label>
                            <input type="date" id="pagData" name="data" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pagDescricao">Descrição (opcional)</label>
                            <input type="text" id="pagDescricao" name="descricao" class="form-control" placeholder="Ex: Parcela 3, Pagamento parcial..." maxlength="255">
                        </div>
                    </div>
                    <div class="alert alert-success mt-3 mb-0">
                        <i class="bi bi-arrow-right-circle"></i>
                        Uma <strong>despesa</strong> será criada automaticamente ao registrar o pagamento.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg"></i> Registrar Pagamento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== MODAL VER PAGAMENTOS ===== --}}
<div class="modal fade" id="modalVerPagamentos" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-list-ul me-2 text-azul" aria-hidden="true"></i>Histórico de Pagamentos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="text-muted mb-3" id="labelDividaHistorico"></h6>
                <div id="listaPagamentos"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

{{-- ===== MODAL EDITAR DIVIDA ===== --}}
<div class="modal fade" id="modalEditarDivida" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down modal-dialog-scrollable">
        <div class="modal-content">
            <form id="formEditarDivida" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2 valor-atencao" aria-hidden="true"></i>Editar Dívida</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="editDescricao">Descrição *</label>
                            <input type="text" name="descricao" id="editDescricao" class="form-control" required maxlength="255">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="editCredor">Credor</label>
                            <input type="text" name="credor" id="editCredor" class="form-control" maxlength="255">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="editValorTotal">Valor Total *</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:rgba(20,20,35,0.8);color:#aaa;border-color:rgba(255,255,255,0.08);">R$</span>
                                <input type="number" name="valor_total" id="editValorTotal" class="form-control" step="0.01" min="0.01" inputmode="decimal" required>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="editDataInicio">Data de Início *</label>
                            <input type="date" name="data_inicio" id="editDataInicio" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="editDataVencimento">Data de Vencimento</label>
                            <input type="date" name="data_vencimento" id="editDataVencimento" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="editCategoria">Categoria</label>
                            <input type="text" name="categoria" id="editCategoria" class="form-control" list="listaCategoriasDividaEdit" maxlength="100">
                            <datalist id="listaCategoriasDividaEdit">
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->nome }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="editObservacoes">Observações</label>
                            <input type="text" name="observacoes" id="editObservacoes" class="form-control" maxlength="500">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="editTaxaJuros">Taxa de Juros Mensal (%) <span class="text-muted">— opcional</span></label>
                            <input type="number" name="taxa_juros_mensal" id="editTaxaJuros" class="form-control" step="0.01" min="0" inputmode="decimal">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== FORM EXCLUSAO ===== --}}
<form id="formExcluirDivida" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@section('scripts')
<script>
function abrirModalPagamento(dividaId, descricao, valorRestante) {
    const form = document.getElementById('formPagamento');
    form.action = '/dividas/' + dividaId + '/pagamentos';
    document.getElementById('labelDividaPagamento').textContent = 'Dívida: ' + descricao;

    if (valorRestante > 0) {
        document.getElementById('infoRestante').style.display = 'block';
        document.getElementById('textoRestante').textContent = 'R$ ' + valorRestante.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('valorPagamento').value = valorRestante.toFixed(2);
    } else {
        document.getElementById('infoRestante').style.display = 'none';
        document.getElementById('valorPagamento').value = '';
    }

    new bootstrap.Modal(document.getElementById('modalPagamento')).show();
}

function abrirModalPagamentos(dividaId, descricao, pagamentos) {
    document.getElementById('labelDividaHistorico').textContent = descricao;

    let html = '';
    if (!pagamentos || pagamentos.length === 0) {
        html = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><p class="mt-2">Nenhum pagamento registrado.</p></div>';
    } else {
        // Sort by date descending
        const sorted = [...pagamentos].sort((a, b) => new Date(b.data) - new Date(a.data));
        html = '<div class="table-responsive"><table class="table table-hover">';
        html += '<thead><tr><th>Data</th><th>Valor</th><th>Descrição</th><th>Despesa</th><th></th></tr></thead><tbody>';
        sorted.forEach(p => {
            const data = p.data ? new Date(p.data + 'T00:00:00').toLocaleDateString('pt-BR') : '-';
            const valor = parseFloat(p.valor || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const desc = p.descricao || '-';
            const hasDespesa = p.despesa_id ? '<span class="badge" style="background:rgba(0,255,136,0.15);color:#00ff88;"><i class="bi bi-check"></i> Despesa criada</span>' : '-';
            html += `<tr>
                <td>${data}</td>
                <td class="valor-positivo">R$ ${valor}</td>
                <td>${desc}</td>
                <td>${hasDespesa}</td>
                <td>
                    <form action="/dividas/${dividaId}/pagamentos/${p.id}" method="POST" data-confirm="Remover pagamento?" data-confirm-item="R$ ${valor} · ${data}" data-confirm-detalhe="${p.despesa_id ? 'A despesa criada para este pagamento também será excluída. ' : ''}Esta ação não pode ser desfeita." data-confirm-botao="Remover">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" aria-label="Remover pagamento">
                            <i class="bi bi-trash" aria-hidden="true"></i>
                        </button>
                    </form>
                </td>
            </tr>`;
        });
        html += '</tbody></table></div>';

        const total = pagamentos.reduce((sum, p) => sum + parseFloat(p.valor || 0), 0);
        html += `<div class="text-end mt-2"><strong class="valor-positivo">Total Pago: R$ ${total.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></div>`;
    }

    document.getElementById('listaPagamentos').innerHTML = html;
    new bootstrap.Modal(document.getElementById('modalVerPagamentos')).show();
}

function abrirModalEditar(id, descricao, credor, valorTotal, dataInicio, dataVencimento, categoria, observacoes, taxaJurosMensal) {
    document.getElementById('formEditarDivida').action = '/dividas/' + id;
    document.getElementById('editDescricao').value = descricao;
    document.getElementById('editCredor').value = credor;
    document.getElementById('editValorTotal').value = valorTotal;
    document.getElementById('editDataInicio').value = dataInicio;
    document.getElementById('editDataVencimento').value = dataVencimento;
    document.getElementById('editCategoria').value = categoria;
    document.getElementById('editObservacoes').value = observacoes;
    document.getElementById('editTaxaJuros').value = taxaJurosMensal || '';

    new bootstrap.Modal(document.getElementById('modalEditarDivida')).show();
}

async function confirmarExclusao(id, descricao) {
    const ok = await confirmarAcao({
        titulo: 'Excluir dívida?',
        item: descricao,
        detalhe: 'Todos os pagamentos e as despesas vinculadas a eles também serão removidos. Esta ação não pode ser desfeita.',
    });
    if (ok) {
        const form = document.getElementById('formExcluirDivida');
        form.action = '/dividas/' + id;
        form.submit();
    }
}
</script>
@endsection
