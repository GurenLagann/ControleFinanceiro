<?php

namespace App\Console\Commands;

use App\Services\AlertasAutomaticosService;
use Illuminate\Console\Command;

class GerarAlertas extends Command
{
    protected $signature = 'financas:gerar-alertas';

    protected $description = 'Gera os alertas automáticos (vencimentos, metas, orçamento, assinaturas). Agendado todo dia às 07:00.';

    public function handle(): int
    {
        $criados = (new AlertasAutomaticosService())->gerar();
        $this->info("{$criados} alerta(s) criado(s).");

        return self::SUCCESS;
    }
}
