{{--
    Tabela de revisão: o usuário escolhe a categoria (ou "Transferência") de cada linha antes de salvar.
    Usada na prévia da importação e em "Categorizar pendentes".

    Recebe $linhas de AplicarCategorizacaoService::linhasParaRevisao(): indice, data, tipo, descricao,
    valor, chave, selecionado, sugerida, nova, bloqueada, opcoes. Envia escolhas[indice][valor|nova].
--}}
@php
    $TRANSF = \App\Services\AplicarCategorizacaoService::TRANSFERENCIA;
    $NOVA = \App\Services\AplicarCategorizacaoService::NOVA;
@endphp
<div class="table-responsive">
    <table class="table table-hover mb-0 tabela-categorizacao">
        <thead>
            <tr>
                <th scope="col">Data</th>
                <th scope="col">Descrição</th>
                <th scope="col" class="text-end">Valor</th>
                <th scope="col" style="min-width: 260px;">Categoria</th>
            </tr>
        </thead>
        <tbody>
            @forelse($linhas as $linha)
                @php
                    $id = 'cat-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $linha['indice']);
                    $data = $linha['data'] instanceof \Carbon\Carbon ? $linha['data'] : \Carbon\Carbon::parse($linha['data']);
                @endphp
                <tr data-chave="{{ $linha['chave'] }}" @class(['opacity-50' => $linha['bloqueada']])>
                    <td class="text-nowrap">{{ $data->format('d/m/Y') }}</td>
                    <td>
                        <span class="d-block" style="word-break: break-word;">{{ $linha['descricao'] }}</span>
                        @if($linha['bloqueada'])
                            <span class="badge bg-secondary">Já importado</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap {{ $linha['tipo'] === 'receita' ? 'valor-positivo' : 'valor-negativo' }}">
                        {{ $linha['tipo'] === 'receita' ? '+' : '−' }} R$ {{ number_format($linha['valor'], 2, ',', '.') }}
                    </td>
                    <td>
                        @unless($linha['bloqueada'])
                            <label class="visually-hidden" for="{{ $id }}">Categoria de {{ $linha['descricao'] }}</label>
                            <div class="d-flex align-items-center gap-2">
                                <select class="form-select form-select-sm select-categoria" id="{{ $id }}" name="escolhas[{{ $linha['indice'] }}][valor]">
                                    <option value="" @selected($linha['selecionado'] === '')>— sem categoria —</option>
                                    @if(count($linha['opcoes']))
                                        <optgroup label="Categorias">
                                            @foreach($linha['opcoes'] as $nome)
                                                <option value="{{ $nome }}" @selected($linha['selecionado'] === $nome)>{{ $nome }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    <option value="{{ $TRANSF }}" @selected($linha['selecionado'] === $TRANSF)>Transferência (não conta nos totais)</option>
                                    <option value="{{ $NOVA }}" @selected($linha['selecionado'] === $NOVA)>+ Nova categoria…</option>
                                </select>
                                @if($linha['sugerida'])
                                    <span class="badge-sugerida" title="Pré-preenchida pela sua última escolha para um lançamento igual">sugerida</span>
                                @endif
                            </div>
                            <label class="visually-hidden" for="{{ $id }}-nova">Nome da nova categoria</label>
                            <input type="text" id="{{ $id }}-nova" name="escolhas[{{ $linha['indice'] }}][nova]" value="{{ $linha['nova'] }}"
                                   class="form-control form-control-sm mt-1 campo-nova" maxlength="100" placeholder="Nome da nova categoria"
                                   @if($linha['selecionado'] !== $NOVA) hidden @endif>
                            <button type="button" class="btn btn-link btn-sm p-0 mt-1 aplicar-iguais text-azul" hidden></button>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <div class="empty-state">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <p>{{ $vazio ?? 'Nenhuma linha para revisar.' }}</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@once
<style>
    .badge-sugerida { font-size: var(--fs-xs); color: var(--cor-destaque-texto); border: 1px solid rgba(var(--rgb-destaque), 0.45); border-radius: 10px; padding: 1px 7px; white-space: nowrap; }
    .tabela-categorizacao td { vertical-align: middle; }
</style>
<script>
(function () {
    // Mostra o campo de nome quando "+ Nova categoria…" é escolhido.
    // Depois de mudar uma linha, oferece aplicar a mesma escolha às linhas iguais (mesma chave).
    const NOVA = @json($NOVA);
    const linhasIguais = (tr) => [...document.querySelectorAll('.tabela-categorizacao tr[data-chave]')]
        .filter(o => o !== tr && o.dataset.chave === tr.dataset.chave && o.querySelector('.select-categoria'));

    document.addEventListener('change', (e) => {
        const select = e.target.closest('.select-categoria');
        if (!select) return;
        const tr = select.closest('tr');
        tr.querySelector('.campo-nova').hidden = select.value !== NOVA;
        if (select.value === NOVA) tr.querySelector('.campo-nova').focus();
        tr.querySelector('.badge-sugerida')?.remove();

        const iguais = linhasIguais(tr);
        const botao = tr.querySelector('.aplicar-iguais');
        botao.hidden = iguais.length === 0;
        botao.textContent = `Aplicar às outras ${iguais.length} linha(s) iguais`;
    });

    document.addEventListener('click', (e) => {
        const botao = e.target.closest('.aplicar-iguais');
        if (!botao) return;
        const tr = botao.closest('tr');
        const valor = tr.querySelector('.select-categoria').value;
        const nova = tr.querySelector('.campo-nova').value;
        const iguais = linhasIguais(tr);
        iguais.forEach(o => {
            const s = o.querySelector('.select-categoria');
            if (![...s.options].some(op => op.value === valor)) return; // categoria incompatível com o tipo da linha
            s.value = valor;
            o.querySelector('.campo-nova').value = nova;
            o.querySelector('.campo-nova').hidden = valor !== NOVA;
            o.querySelector('.badge-sugerida')?.remove();
        });
        botao.hidden = true;
        const regiao = document.getElementById('regiaoAnuncio');
        if (regiao) regiao.textContent = `Escolha aplicada a ${iguais.length} linha(s).`;
    });
})();
</script>
@endonce
