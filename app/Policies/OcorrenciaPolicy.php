<?php

namespace App\Policies;

use App\Models\Ocorrencia;
use App\Models\User;

class OcorrenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->temPermissao('visualizar_ocorrencias')
            || $user->temPermissao('atender_ocorrencias');
    }

    public function view(User $user, Ocorrencia $ocorrencia): bool
    {
        if ($user->temPermissao('atender_ocorrencias') && $user->entidade_id) {
            return $ocorrencia->entidade_atual_id === $user->entidade_id;
        }

        if ($user->temPermissao('visualizar_ocorrencias')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Ocorrencia $ocorrencia): bool
    {
        return $user->temPermissao('gestao_ocorrencias');
    }

    public function validar(User $user, Ocorrencia $ocorrencia): bool
    {
        return $user->temPermissao('validar_ocorrencias');
    }

    public function encaminhar(User $user, Ocorrencia $ocorrencia): bool
    {
        return $user->temPermissao('encaminhar_ocorrencias');
    }

    public function alterarPrioridade(User $user, Ocorrencia $ocorrencia): bool
    {
        return $user->temPermissao('gestao_ocorrencias')
            || in_array($user->papel?->nome, ['administrador', 'operador_entidade']);
    }

    public function atualizarEstado(User $user, Ocorrencia $ocorrencia): bool
    {
        return $user->temPermissao('gestao_ocorrencias')
            || in_array($user->papel?->nome, ['administrador', 'operador_entidade']);
    }

    public function resolver(User $user, Ocorrencia $ocorrencia): bool
    {
        if ($user->temPermissao('gestao_ocorrencias')) {
            return true;
        }

        if ($user->temPermissao('atender_ocorrencias') && $user->entidade_id) {
            return $ocorrencia->entidade_atual_id === $user->entidade_id;
        }

        return false;
    }

    public function aceitar(User $user, Ocorrencia $ocorrencia): bool
    {
        if (! $user->temPermissao('atender_ocorrencias') || ! $user->entidade_id) {
            return false;
        }

        return $ocorrencia->entidade_atual_id === $user->entidade_id
            && $ocorrencia->status === 'encaminhada';
    }

    public function atender(User $user, Ocorrencia $ocorrencia): bool
    {
        if ($user->temPermissao('gestao_ocorrencias')) {
            return true;
        }

        if ($user->temPermissao('atender_ocorrencias') && $user->entidade_id) {
            return $ocorrencia->entidade_atual_id === $user->entidade_id;
        }

        return false;
    }
}