<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use App\Models\AuditLog;
use App\Models\Categoria;
use Carbon\Carbon;

class AuditoriaTest extends TestCase
{
    public function test_atualizar_model_nao_grava_valores_antigos_no_documento(): void
    {
        $categoria = Categoria::create(['nome' => 'Original', 'cor' => '#000000', 'icone' => 'tag', 'tipo' => 'ambos']);

        $categoria->update(['nome' => 'Primeira edicao']);
        $categoria->update(['nome' => 'Segunda edicao']);

        $doc = Categoria::raw(fn ($c) => $c->findOne(['_id' => $categoria->getKey()]));
        $this->assertArrayNotHasKey('auditOldValues', (array) $doc);
        $this->assertArrayNotHasKey('auditOldValues', Categoria::find($categoria->getKey())->getAttributes());
    }

    public function test_log_de_atualizacao_registra_valores_antigos_e_novos(): void
    {
        $categoria = Categoria::create(['nome' => 'Original', 'cor' => '#000000', 'icone' => 'tag', 'tipo' => 'ambos']);

        $categoria->update(['nome' => 'Editada']);

        $log = AuditLog::where('action', 'update')->where('model_id', (string) $categoria->getKey())->first();
        $this->assertNotNull($log);
        $this->assertSame('Original', $log->old_values['nome']);
        $this->assertSame('Editada', $log->new_values['nome']);
        $this->assertArrayNotHasKey('auditOldValues', $log->old_values);
        $this->assertArrayNotHasKey('auditOldValues', $log->new_values);
    }

    #[DataProvider('diasInvalidosProvider')]
    public function test_limpar_logs_rejeita_dias_invalido($dias): void
    {
        $log = AuditLog::create(['model_type' => 'X', 'model_id' => '1', 'action' => 'create', 'old_values' => [], 'new_values' => []]);
        $log->created_at = Carbon::now()->subDays(2);
        $log->save();

        $response = $this->post('/logs/limpar', ['dias' => $dias]);

        $response->assertSessionHasErrors('dias');
        $this->assertSame(1, AuditLog::count());
    }

    public static function diasInvalidosProvider(): array
    {
        return [
            'negativo' => [-1],
            'zero' => [0],
            'texto' => ['abc'],
        ];
    }

    public function test_limpar_logs_remove_apenas_logs_mais_antigos_que_o_limite(): void
    {
        $antigo = AuditLog::create(['model_type' => 'X', 'model_id' => '1', 'action' => 'create', 'old_values' => [], 'new_values' => []]);
        $antigo->created_at = Carbon::now()->subDays(40);
        $antigo->save();
        AuditLog::create(['model_type' => 'X', 'model_id' => '2', 'action' => 'create', 'old_values' => [], 'new_values' => []]);

        $response = $this->post('/logs/limpar', ['dias' => 30]);

        $response->assertRedirect(route('logs.index'));
        $this->assertSame(1, AuditLog::count());
        $this->assertSame('2', AuditLog::first()->model_id);
    }
}
