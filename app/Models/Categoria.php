<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $fillable = ['nome', 'descricao', 'icone', 'prioridade_padrao', 'ativo'];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function ocorrencias()
    {
        return $this->hasMany(Ocorrencia::class);
    }

    public function servicos()
    {
        return $this->hasMany(Servico::class);
    }
}
