<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Soma lançamentos por dia, mês e dia da semana em uma única passada.
 *
 * O dashboard filtrava a coleção inteira ~32 vezes, e cada acesso a `->data` cria um Carbon
 * (cast). Aqui cada lançamento é lido uma vez; as consultas depois são só buscas no array.
 */
class SomaPorPeriodo
{
    /** @var array<string, float> 'Y-m-d' => soma */
    private array $porDia = [];

    /** @var array<string, float> 'Y-m' => soma */
    private array $porMes = [];

    /** @var array<int, float> 0 (domingo) a 6 (sábado) => soma */
    private array $porDiaSemana = [0, 0, 0, 0, 0, 0, 0];

    public function __construct(iterable $lancamentos)
    {
        foreach ($lancamentos as $lancamento) {
            $data = $lancamento->data;
            if (!$data) {
                continue;
            }

            $valor = (float) $lancamento->valor;
            $dia = $data->format('Y-m-d');
            $mes = substr($dia, 0, 7);

            $this->porDia[$dia] = ($this->porDia[$dia] ?? 0) + $valor;
            $this->porMes[$mes] = ($this->porMes[$mes] ?? 0) + $valor;
            $this->porDiaSemana[$data->dayOfWeek] += $valor;
        }
    }

    public function dia(Carbon $data): float
    {
        return $this->porDia[$data->format('Y-m-d')] ?? 0;
    }

    public function mes(Carbon $data): float
    {
        return $this->porMes[$data->format('Y-m')] ?? 0;
    }

    /** @return array<int, float> */
    public function porDiaSemana(): array
    {
        return $this->porDiaSemana;
    }
}
