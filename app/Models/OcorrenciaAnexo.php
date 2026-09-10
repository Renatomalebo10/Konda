<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcorrenciaAnexo extends Model
{
    protected $table = 'ocorrencia_anexos';

    protected $fillable = [
        'ocorrencia_id',
        'caminho',
        'nome_original',
        'tipo',
        'tamanho',
        'hash_arquivo',
    ];

    public function ocorrencia()
    {
        return $this->belongsTo(Ocorrencia::class);
    }
}
