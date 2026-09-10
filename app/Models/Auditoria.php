<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model
{
    protected $table = 'auditoria';

    protected $fillable = [
        'usuario_id',
        'acao',
        'recurso',
        'recurso_id',
        'ip',
        'user_agent',
    ];

    public static function registrar(
        ?int $usuarioId,
        string $acao,
        ?string $recurso = null,
        ?int $recursoId = null,
        ?\Illuminate\Http\Request $request = null
    ): void {
        static::create([
            'usuario_id' => $usuarioId,
            'acao' => $acao,
            'recurso' => $recurso,
            'recurso_id' => $recursoId,
            'ip' => $request?->ip(),
            'user_agent' => $request ? substr($request->userAgent() ?? '', 0, 255) : null,
        ]);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }
}
