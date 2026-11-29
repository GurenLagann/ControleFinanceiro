@extends('layouts.app')

@section('page-title', 'Categorizar pendentes')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-11">
        @if($total > 0)
            <div class="visivel card mb-3">
                <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
                    <div>
                        <span class="badge bg-warning">{{ $total }} lançamento(s) sem categoria</span>
                        @if($naoExibidas > 0)
                            <span class="badge bg-secondary">{{ $naoExibidas }} pendentes não exibidas — salve estas para ver as próximas</span>
                        @endif
                        <p class="text-muted small mb-0 mt-2">Escolha a categoria das linhas que quiser e salve. As que ficarem "— sem categoria —" continuam pendentes.</p>
                    </div>
                    <button type="submit" form="formCategorizar" class="btn btn-success btn-sm">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar escolhas
                    </button>
                </div>
            </div>
        @endif

        <form action="{{ route('categorizacao.salvar') }}" method="POST" id="formCategorizar">
            @csrf
            <div class="visivel card">
                <div class="card-body p-0">
                    @include('partials._tabela-categorizacao', ['linhas' => $linhas, 'vazio' => 'Tudo categorizado. Novos lançamentos sem categoria aparecem aqui.'])
                </div>
                @if($total > 0)
                    <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <strong>Pagamento de fatura:</strong> marque como Transferência só quando as compras do cartão também forem importadas. Antes disso, os gastos do cartão somem dos totais.
                        </small>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar escolhas
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
