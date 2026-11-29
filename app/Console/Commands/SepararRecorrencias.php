<?php

namespace App\Console\Commands;

use App\Models\Despesa;
use App\Models\Receita;
use App\Services\CacheService;
use Illuminate\Console\Command;

/**
 * Recorrências passaram a ser só previsão (não contam como lançamento real).
 * Antes, o documento recorrente também contava na sua própria data; para não
 * apagar esse histórico, cria uma cópia como lançamento normal, ligada ao modelo
 * por origem_recorrente_id. Idempotente: modelos que já têm cópia são ignorados.
 */
class SepararRecorrencias extends Command
{
    protected $signature = 'financas:separar-recorrencias';

    protected $description = 'Preserva como lançamento real o histórico dos modelos de recorrência';

    public function handle(): int
    {
        $criados = 0;

        foreach ([Receita::class, Despesa::class] as $model) {
            $modelos = $model::todos()->where('recorrente', true)->get();

            foreach ($modelos as $modelo) {
                $id = (string) $modelo->_id;
                if ($model::todos()->where('origem_recorrente_id', $id)->exists()) {
                    continue;
                }

                $model::create([
                    'descricao' => $modelo->descricao,
                    'valor' => (float) $modelo->valor,
                    'data' => $modelo->data,
                    'categoria' => $modelo->categoria,
                    'recorrente' => false,
                    'ativo' => true,
                    'origem_recorrente_id' => $id,
                ]);
                $criados++;
            }
        }

        CacheService::clearReceitas();
        CacheService::clearDespesas();

        $this->info("{$criados} lançamento(s) criado(s) a partir de recorrências.");

        return self::SUCCESS;
    }
}
