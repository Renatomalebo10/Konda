<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'telefone',
        'password',
        'papel_id',
        'entidade_id',
        'estado',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function papel()
    {
        return $this->belongsTo(Papel::class);
    }

    public function entidade()
    {
        return $this->belongsTo(Entidade::class);
    }

    public function pertenceAEntidade(): bool
    {
        return $this->entidade_id !== null;
    }

    public function eOperadorDaEntidade(?Entidade $entidade = null): bool
    {
        if (! $this->temPerfil('operador_entidade')) {
            return false;
        }

        return $entidade ? $this->entidade_id === $entidade->id : $this->pertenceAEntidade();
    }

    public function permissoes()
    {
        return $this->hasManyThrough(Permissao::class, Papel::class, 'id', 'id', 'papel_id', 'id');
    }

    public function temPerfil(string $papel): bool
    {
        return $this->papel?->nome === $papel;
    }

    public function temPermissao(string $permissao): bool
    {
        return $this->papel?->permissoes()->where('permissoes.nome', $permissao)->exists() ?? false;
    }

    public function ocorrencias()
    {
        return $this->hasMany(Ocorrencia::class, 'usuario_id');
    }

    public function auditoria()
    {
        return $this->hasMany(Auditoria::class, 'usuario_id');
    }

    public function notificacoes()
    {
        return $this->hasMany(Notificacao::class, 'usuario_id');
    }

    public function notificacoesNaoLidas()
    {
        return $this->notificacoes()->whereNull('lida_em');
    }
}
