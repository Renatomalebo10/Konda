<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servico extends Model
{
    protected $fillable = [
        'entidade_id',
        'categoria_id',
        'nome',
        'descricao',
        'telefone',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function entidade()
    {
        return $this->belongsTo(Entidade::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function atribuicoes()
    {
        return $this->hasMany(Atribuicao::class);
    }
}
