<?php

namespace App\Models\Concerns;

/**
 * Grava no MongoDB os campos com cast numérico/booleano no tipo nativo.
 *
 * O Eloquent só aplica $casts na leitura: o que vem de formulário ("100.50", "10", "1")
 * seria gravado como texto, e somas, filtros e ordenações feitos no banco ignoram texto
 * (ex.: Despesa::where(...)->sum('valor') devolvia 0 para lançamentos manuais).
 */
trait TiposNativos
{
    protected static function bootTiposNativos(): void
    {
        static::saving(function ($model) {
            foreach ($model->getCasts() as $campo => $cast) {
                $atributos = $model->getAttributes();
                if (!array_key_exists($campo, $atributos) || !is_string($atributos[$campo])) {
                    continue;
                }

                $convertido = self::paraTipoNativo($cast, $atributos[$campo]);

                if ($convertido !== $atributos[$campo]) {
                    $model->setAttribute($campo, $convertido);
                }
            }
        });
    }

    /**
     * Converte um texto vindo de formulário para o tipo do cast (float, int ou bool).
     * Textos não numéricos e casts de outros tipos voltam inalterados.
     */
    public static function paraTipoNativo(string $cast, mixed $original): mixed
    {
        if (!is_string($original)) {
            return $original;
        }

        $valor = trim($original);

        return match (strtolower(strtok($cast, ':'))) {
            'float', 'double', 'real' => $valor === '' ? null : (is_numeric($valor) ? (float) $valor : $original),
            'int', 'integer' => $valor === '' ? null : (is_numeric($valor) ? (int) $valor : $original),
            'bool', 'boolean' => $valor === '' ? null : filter_var($valor, FILTER_VALIDATE_BOOLEAN),
            default => $original,
        };
    }
}
