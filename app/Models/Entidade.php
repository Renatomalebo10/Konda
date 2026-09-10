<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Entidade extends Model
{
    protected $fillable = [
        'nome',
        'tipo',
        'descricao',
        'telefone',
        'email',
        'endereco',
        'latitude',
        'longitude',
        'ativo',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'ativo' => 'boolean',
    ];

    public function servicos()
    {
        return $this->hasMany(Servico::class);
    }

    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    public function atribuicoes()
    {
        return $this->hasMany(Atribuicao::class);
    }

    public function ocorrencias()
    {
        return $this->hasMany(Ocorrencia::class, 'entidade_atual_id');
    }

    public function ocorrenciasAtribuidas()
    {
        return Ocorrencia::whereHas('atribuicoes', fn ($q) => $q->where('entidade_id', $this->id));
    }

    public function usuariosOperadores()
    {
        return $this->hasMany(User::class)->whereHas('papel', fn ($q) => $q->where('nome', 'operador_entidade'));
    }
}
