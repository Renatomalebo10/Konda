<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacao extends Model
{
    protected $table = 'notificacoes';

    protected $fillable = [
        'usuario_id',
        'ocorrencia_id',
        'titulo',
        'mensagem',
        'link',
        'lida_em',
    ];

    protected $casts = [
        'lida_em' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }

    public function ocorrencia()
    {
        return $this->belongsTo(Ocorrencia::class);
    }

    public function getLidaAttribute(): bool
    {
        return $this->lida_em !== null;
    }
}
