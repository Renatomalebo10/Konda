<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Atribuicao extends Model
{
    protected $table = 'atribuicoes';

    const STATUS_ATRIBUICAO = [
        'encaminhada' => 'Encaminhada',
        'em_atendimento' => 'Em atendimento',
        'concluida' => 'Concluída',
    ];

    protected $fillable = [
        'ocorrencia_id',
        'entidade_id',
        'servico_id',
        'operador_id',
        'observacao',
        'status_atribuicao',
        'atribuido_em',
        'aceito_em',
        'concluido_em',
    ];

    protected $casts = [
        'atribuido_em' => 'datetime',
        'aceito_em' => 'datetime',
        'concluido_em' => 'datetime',
    ];

    public function ocorrencia()
    {
        return $this->belongsTo(Ocorrencia::class);
    }

    public function entidade()
    {
        return $this->belongsTo(Entidade::class);
    }

    public function servico()
    {
        return $this->belongsTo(Servico::class);
    }

    public function operador()
    {
        return $this->belongsTo(User::class, 'operador_id');
    }

    public function getStatusAtribuicaoLabelAttribute(): string
    {
        return self::STATUS_ATRIBUICAO[$this->status_atribuicao] ?? $this->status_atribuicao;
    }

    public function scopeAtivas($query)
    {
        return $query->where('status_atribuicao', '!=', 'concluida');
    }
}