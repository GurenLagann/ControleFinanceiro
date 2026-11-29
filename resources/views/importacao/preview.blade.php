@extends('layouts.app')

@section('page-title', 'Importar Extrato — Revisão')

@section('content')
@php $paraImportar = count($linhas) - $duplicadas; @endphp
<div class="row justify-content-center">
    <div class="col-12 col-xl-11">
        <div class="visivel card mb-3">
            <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
                <div>
                    @if($fatura)
                        <p class="mb-2"><i class="bi bi-credit-card" aria-hidden="true"></i>
                            <strong>Fatura {{ $fatura['cartao'] }}</strong> — vence {{ $fatura['vencimento']->format('d/m/Y') }}
                        </p>
                        @if($fatura['fora_do_ciclo'] > 0)
                            <div class="alert alert-warning py-2 small mb-2" role="alert">
                                {{ $fatura['fora_do_ciclo'] }} linha(s) fora do ciclo desta fatura. Confira o dia de fechamento do cartão antes de salvar.
                            </div>
                        @endif
                    @endif
                    <span class="badge bg-success">{{ $paraImportar }} linha(s) para importar</span>
                    @if($duplicadas > 0)
                        <span class="badge bg-secondary">{{ $duplicadas }} já importada(s) antes (serão ignoradas)</span>
                    @endif
                    @if($ignoradas > 0)
                        <span class="badge bg-secondary">{{ $ignoradas }} pagamento da fatura ignorado (já vem pelo extrato)</span>
                    @endif
                    @if($erros > 0)
                        <span class="badge bg-danger">{{ $erros }} linha(s) com erro (serão ignoradas)</span>
                    @endif
                    <p class="text-muted small mb-0 mt-2">Escolha a categoria de cada linha antes de salvar. Linhas sem categoria também podem ser salvas.</p>
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('importacao.cancelar') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cancelar</button>
                    </form>
                    <button type="submit" form="formConfirmarImportacao" class="btn btn-success btn-sm" @disabled($paraImportar === 0)>
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar {{ $paraImportar }} lançamento(s)
                    </button>
                </div>
            </div>
        </div>

        <form action="{{ route('importacao.confirmar') }}" method="POST" id="formConfirmarImportacao">
            @csrf
            <input type="hidden" name="previa" value="{{ $previa }}">
            <div class="visivel card">
                <div class="card-body p-0">
                    @include('partials._tabela-categorizacao', ['linhas' => $linhas, 'vazio' => 'Nenhuma linha válida encontrada no arquivo.'])
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <small class="text-muted">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <strong>Pagamento de fatura:</strong> marque como Transferência só quando as compras do cartão também forem importadas. Antes disso, os gastos do cartão somem dos totais.
                    </small>
                    <button type="submit" class="btn btn-success btn-sm" @disabled($paraImportar === 0)>
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar {{ $paraImportar }} lançamento(s)
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
