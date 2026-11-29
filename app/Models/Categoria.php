<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use App\Models\Concerns\TiposNativos;
use App\Traits\Auditable;

class Categoria extends Model
{
    use Auditable, TiposNativos;
    protected $connection = 'mongodb';
    protected $collection = 'categorias';

    protected $fillable = [
        'nome',
        'cor',
        'icone',
        'tipo', // 'receita', 'despesa', 'ambos'
        'ativo',
        'orcamento_mensal',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'orcamento_mensal' => 'float',
    ];

    protected $attributes = [
        'ativo' => true,
        'tipo' => 'ambos',
    ];

    public function scopeAtivas($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeParaReceitas($query)
    {
        return $query->whereIn('tipo', ['receita', 'ambos']);
    }

    public function scopeParaDespesas($query)
    {
        return $query->whereIn('tipo', ['despesa', 'ambos']);
    }
}
