<?php

namespace App\Console\Commands;

use App\Models\Cartao;
use App\Models\Categoria;
use App\Models\Despesa;
use App\Models\Divida;
use App\Models\Meta;
use App\Models\Receita;
use App\Services\CacheService;
use Illuminate\Console\Command;

/**
 * Converte para número/booleano os campos que formulários gravaram como texto antes
 * do trait TiposNativos. Idempotente: registros já corretos não são tocados.
 */
class NormalizarNumeros extends Command
{
    protected $signature = 'financas:normalizar-numeros';

    protected $description = 'Converte valores numéricos/booleanos salvos como texto para o tipo nativo';

    public function handle(): int
    {
        $corrigidos = 0;

        foreach ([Receita::class, Despesa::class, Divida::class, Meta::class, Cartao::class, Categoria::class] as $classe) {
            // sem escopos: inclui modelos de recorrência e transferências
            $consulta = $classe::query()->withoutGlobalScopes();

            foreach ($consulta->get() as $registro) {
                $atributos = $registro->getAttributes();
                $set = [];
                foreach ($registro->getCasts() as $campo => $cast) {
                    if (!array_key_exists($campo, $atributos)) {
                        continue;
                    }
                    $novo = $classe::paraTipoNativo($cast, $atributos[$campo]);
                    if ($novo !== $atributos[$campo]) {
                        $set[$campo] = $novo;
                    }
                }

                // Gravação direta: o save() do Eloquent compara valores já convertidos pelo
                // cast ('5000.00' == 5000.0) e não gravaria nada.
                if ($set) {
                    $classe::query()->withoutGlobalScopes()->getQuery()->where('_id', $registro->getKey())->update($set);
                    $corrigidos++;
                }
            }
        }

        CacheService::clearAll();
        $this->info("{$corrigidos} registro(s) corrigido(s).");

        return self::SUCCESS;
    }
}
