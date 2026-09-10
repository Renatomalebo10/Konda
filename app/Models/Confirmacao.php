<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Confirmacao extends Model
{
    protected $table = 'confirmacoes';

    protected $fillable = ['ocorrencia_id', 'usuario_id', 'tipo', 'observacao'];

    public function ocorrencia()
    {
        return $this->belongsTo(Ocorrencia::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
