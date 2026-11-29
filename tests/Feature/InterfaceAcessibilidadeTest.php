<?php

namespace Tests\Feature;

use App\Models\Cartao;
use Tests\TestCase;

class InterfaceAcessibilidadeTest extends TestCase
{
    public function test_mensagem_de_erro_da_sessao_aparece_na_tela(): void
    {
        // Confirmar importação sem prévia redireciona com session('error'), que antes não era exibido.
        $this->followingRedirects()
            ->post('/importar/confirmar')
            ->assertOk()
            ->assertSee('Nenhuma linha para importar. Envie o arquivo novamente.')
            ->assertSee('data-anunciar', false);
    }

    public function test_layout_tem_regiao_de_anuncio_para_leitores_de_tela(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="regiaoAnuncio"', false)
            ->assertSee('aria-live="polite"', false);
    }

    public function test_botao_de_ativar_cartao_tem_nome_acessivel(): void
    {
        Cartao::create(['nome' => 'Nubank', 'limite' => 1000, 'dia_fechamento' => 1, 'dia_vencimento' => 8, 'ativo' => true]);

        $this->get('/cartoes')->assertOk()->assertSee('aria-label="Desativar cartão Nubank"', false);
    }

    public function test_textos_da_interface_com_acento(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Transações')
            ->assertSee('Configurações')
            ->assertDontSee('>Transacoes<', false);

        $this->get('/backup')->assertOk()
            ->assertSee('Backup e Restauração')
            ->assertDontSee('Restauracao');

        $this->get('/logs')->assertOk()->assertDontSee('ultimos');
    }

    public function test_dashboard_nao_repete_botoes_de_nova_receita_e_despesa_no_topo(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '> Nova Receita</button>'));
        $this->assertStringNotContainsString('aria-label="Nova receita"', $html);
        $this->assertStringContainsString('Várias despesas', $html);
    }
}
