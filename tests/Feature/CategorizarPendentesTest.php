<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Receita;
use Carbon\Carbon;
use Tests\TestCase;

class CategorizarPendentesTest extends TestCase
{
    private function categoria(string $nome = 'Casa', string $tipo = 'ambos'): void
    {
        Categoria::create(['nome' => $nome, 'cor' => '#00ff88', 'icone' => 'tag', 'tipo' => $tipo, 'ativo' => true]);
    }

    public function test_lista_so_pendentes(): void
    {
        Despesa::create(['descricao' => 'Pendente A', 'valor' => 10.0, 'data' => Carbon::today()]);
        Despesa::create(['descricao' => 'Categorizada B', 'valor' => 10.0, 'data' => Carbon::today(), 'categoria' => 'Casa']);
        Despesa::create(['descricao' => 'Transferencia C', 'valor' => 10.0, 'data' => Carbon::today(), 'transferencia' => true]);
        Receita::create(['descricao' => 'Modelo D', 'valor' => 10.0, 'data' => Carbon::today(), 'recorrente' => true]);
        Receita::create(['descricao' => 'Pendente E', 'valor' => 10.0, 'data' => Carbon::today(), 'categoria' => '']);

        $html = $this->get('/categorizar')->assertOk()->getContent();

        $this->assertStringContainsString('Pendente A', $html);
        $this->assertStringContainsString('Pendente E', $html);
        $this->assertStringNotContainsString('Categorizada B', $html);
        $this->assertStringNotContainsString('Transferencia C', $html);
        $this->assertStringNotContainsString('Modelo D', $html);
    }

    public function test_salvar_atualiza_apenas_linhas_alteradas(): void
    {
        $this->categoria();
        $a = Despesa::create(['descricao' => 'Pendente A', 'valor' => 10.0, 'data' => Carbon::today()]);
        $b = Despesa::create(['descricao' => 'Pendente B', 'valor' => 10.0, 'data' => Carbon::today()]);
        $antes = Despesa::find((string) $b->_id)->updated_at;

        $this->post('/categorizar', ['escolhas' => [
            'despesa:' . $a->_id => ['valor' => 'Casa'],
            'despesa:' . $b->_id => ['valor' => ''],
        ]])->assertRedirect(route('categorizacao.index'));

        $this->assertSame('Casa', Despesa::find((string) $a->_id)->categoria);
        $this->assertNull(Despesa::find((string) $b->_id)->categoria);
        $this->assertEquals($antes, Despesa::find((string) $b->_id)->updated_at);
    }

    public function test_marcar_como_transferencia_tira_da_lista(): void
    {
        $a = Despesa::create(['descricao' => 'Pagamento de fatura', 'valor' => 900.0, 'data' => Carbon::today()]);

        $this->post('/categorizar', ['escolhas' => ['despesa:' . $a->_id => ['valor' => '__transferencia__']]])->assertRedirect();

        $this->assertTrue(Despesa::todos()->find((string) $a->_id)->transferencia);
        $this->get('/categorizar')->assertOk()->assertDontSee('Pagamento de fatura');
    }

    public function test_limite_de_200_mais_recentes(): void
    {
        for ($i = 0; $i < 205; $i++) {
            Despesa::create(['descricao' => "Pendente {$i}", 'valor' => 1.0, 'data' => Carbon::create(2026, 1, 1)->addDays($i)]);
        }

        $response = $this->get('/categorizar')->assertOk();

        $this->assertSame(200, substr_count($response->getContent(), 'class="form-select form-select-sm select-categoria"'));
        $response->assertSee('5 pendentes não exibidas');
        $response->assertSee('Pendente 204');      // mais recente
        $response->assertDontSee('Pendente 0<');   // mais antiga fica de fora
    }

    public function test_menu_mostra_contador_de_pendentes(): void
    {
        for ($i = 0; $i < 3; $i++) {
            Despesa::create(['descricao' => "P{$i}", 'valor' => 1.0, 'data' => Carbon::today()]);
        }

        $this->get('/')->assertOk()
            ->assertSee('Categorizar')
            ->assertSee('aria-label="3 lançamentos sem categoria"', false);
    }

    public function test_id_de_outro_tipo_ou_inexistente_e_ignorado(): void
    {
        $this->categoria();
        $d = Despesa::create(['descricao' => 'Pendente', 'valor' => 10.0, 'data' => Carbon::today()]);

        $this->post('/categorizar', ['escolhas' => [
            'receita:' . $d->_id => ['valor' => 'Casa'],
            'despesa:000000000000000000000000' => ['valor' => 'Casa'],
            'lixo' => ['valor' => 'Casa'],
        ]])->assertRedirect();

        $this->assertNull(Despesa::find((string) $d->_id)->categoria);
    }

    public function test_sem_pendentes_mostra_tudo_categorizado(): void
    {
        $this->get('/categorizar')->assertOk()->assertSee('Tudo categorizado');
    }
}
