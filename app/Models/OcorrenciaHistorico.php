<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcorrenciaHistorico extends Model
{
    protected $table = 'ocorrencia_historico';

    protected $fillable = [
        'ocorrencia_id',
        'usuario_id',
        'estado_anterior',
        'estado_novo',
        'observacao',
    ];

    public function ocorrencia()
    {
        return $this->belongsTo(Ocorrencia::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getEstadoAnteriorLabelAttribute(): string
    {
        return Ocorrencia::STATUS[$this->estado_anterior] ?? $this->estado_anterior;
    }

    public function getEstadoNovoLabelAttribute(): string
    {
        return Ocorrencia::STATUS[$this->estado_novo] ?? $this->estado_novo;
    }
}
