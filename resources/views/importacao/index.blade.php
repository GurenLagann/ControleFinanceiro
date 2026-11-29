@extends('layouts.app')

@section('page-title', 'Importar Extrato')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="visivel card">
            <div class="card-header bg-light py-2">
                <i class="bi bi-upload"></i> Importar Extrato (CSV)
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    Envie um arquivo CSV no formato <strong>Data;Tipo;Descricao;Valor;Categoria</strong>
                    (o mesmo formato gerado em <a href="{{ route('exportar.csv.transacoes') }}">Exportar &rarr; Transações CSV</a>).
                    Exemplo de linha: <code>28/08/2026;Receita;"Salário";3000,00;"Salário"</code>
                    <br>
                    Também aceitamos o extrato exportado do Nubank no formato <strong>Data,Valor,Identificador,Descrição</strong>:
                    valores negativos viram despesa e positivos viram receita (sem categoria definida).
                    <br>
                    E a fatura do cartão Nubank (<strong>date,title,amount</strong>): as compras entram como despesas do cartão escolhido abaixo.
                </p>

                <form action="{{ route('importacao.preview') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small" for="arquivoImportacao">Arquivo CSV</label>
                        <input type="file" id="arquivoImportacao" name="arquivo" class="form-control" accept=".csv,text/csv" required>
                        @error('arquivo')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    @if($cartoes->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label small" for="cartaoImportacao">Cartão (só para fatura)</label>
                            <select id="cartaoImportacao" name="cartao_id" class="form-select">
                                @if($cartoes->count() > 1)
                                    <option value="">Escolha o cartão da fatura</option>
                                @endif
                                @foreach($cartoes as $cartao)
                                    <option value="{{ $cartao->_id }}" @selected(old('cartao_id') === (string) $cartao->_id)>{{ $cartao->nome }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Ignorado quando o arquivo é um extrato da conta.</div>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-eye"></i> Pré-visualizar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
