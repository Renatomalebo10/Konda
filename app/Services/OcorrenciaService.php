<?php

namespace App\Services;

use App\Models\Atribuicao;
use App\Models\Auditoria;
use App\Models\Entidade;
use App\Models\Notificacao;
use App\Models\Ocorrencia;
use App\Models\OcorrenciaHistorico;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OcorrenciaService
{
    public function alterarEstado(
        Ocorrencia $ocorrencia,
        string $estadoNovo,
        ?string $observacao = null,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        $estadoAnterior = $ocorrencia->status;

        if ($estadoAnterior === $estadoNovo) {
            return $ocorrencia;
        }

        DB::transaction(function () use ($ocorrencia, $estadoAnterior, $estadoNovo, $observacao, $operador) {
            $data = [
                'status' => $estadoNovo,
            ];

            if ($estadoNovo === 'validada') {
                $data['validado_em'] = now();
            }

            if ($estadoNovo === 'resolvida') {
                $data['resolvido_em'] = now();
            }

            $ocorrencia->update($data);

            OcorrenciaHistorico::create([
                'ocorrencia_id' => $ocorrencia->id,
                'usuario_id' => $operador?->id,
                'estado_anterior' => $estadoAnterior,
                'estado_novo' => $estadoNovo,
                'observacao' => $observacao,
            ]);
        });

        if ($request) {
            Auditoria::registrar($operador?->id, 'alterar_estado', 'ocorrencias', $ocorrencia->id, $request);
        }

        $this->notificarMudancaEstado($ocorrencia, $estadoNovo, $operador);

        return $ocorrencia->fresh();
    }

    public function alterarPrioridade(
        Ocorrencia $ocorrencia,
        string $prioridade,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        $ocorrencia->update(['prioridade' => $prioridade]);

        OcorrenciaHistorico::create([
            'ocorrencia_id' => $ocorrencia->id,
            'usuario_id' => $operador?->id,
            'estado_anterior' => null,
            'estado_novo' => $ocorrencia->status,
            'observacao' => "Prioridade alterada para {$ocorrencia->prioridade_label}.",
        ]);

        if ($request) {
            Auditoria::registrar($operador?->id, 'alterar_prioridade', 'ocorrencias', $ocorrencia->id, $request);
        }

        return $ocorrencia->fresh();
    }

    public function encaminhar(
        Ocorrencia $ocorrencia,
        Entidade $entidade,
        ?int $servicoId,
        ?string $observacao,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        if (! $this->podeEncaminhar($ocorrencia, $entidade)) {
            abort(422, 'Ocorrência não pode ser encaminhada para esta entidade.');
        }

        return DB::transaction(function () use ($ocorrencia, $entidade, $servicoId, $observacao, $operador, $request) {
            $atribuicao = Atribuicao::create([
                'ocorrencia_id' => $ocorrencia->id,
                'entidade_id' => $entidade->id,
                'servico_id' => $servicoId,
                'operador_id' => $operador?->id,
                'observacao' => $observacao,
                'status_atribuicao' => 'encaminhada',
                'atribuido_em' => now(),
            ]);

            $ocorrencia->update([
                'status' => 'encaminhada',
                'entidade_atual_id' => $entidade->id,
            ]);

            OcorrenciaHistorico::create([
                'ocorrencia_id' => $ocorrencia->id,
                'usuario_id' => $operador?->id,
                'estado_anterior' => $ocorrencia->getOriginal('status'),
                'estado_novo' => 'encaminhada',
                'observacao' => "Encaminhada para: {$entidade->nome}" . ($atribuicao->servico ? " — {$atribuicao->servico->nome}" : '') . ($observacao ? " ({$observacao})" : '') . ".",
            ]);

            if ($request) {
                Auditoria::registrar($operador?->id, 'encaminhar', 'ocorrencias', $ocorrencia->id, $request);
            }

            $this->notificarEntidade($ocorrencia, $entidade, $operador, 'nova_atribuicao');

            if ($ocorrencia->usuario_id) {
                Notificacao::create([
                    'usuario_id' => $ocorrencia->usuario_id,
                    'ocorrencia_id' => $ocorrencia->id,
                    'titulo' => "Ocorrência {$ocorrencia->protocolo} encaminhada",
                    'mensagem' => "A sua ocorrência foi encaminhada para {$entidade->nome}.",
                ]);
            }

            return $ocorrencia->fresh();
        });
    }

    public function aceitarAtendimento(
        Ocorrencia $ocorrencia,
        ?string $observacao,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        return DB::transaction(function () use ($ocorrencia, $observacao, $operador, $request) {
            $atribuicao = $ocorrencia->atribuicoes()
                ->where('status_atribuicao', '!=', 'concluida')
                ->latest('id')
                ->first();

            if ($atribuicao) {
                $atribuicao->update([
                    'status_atribuicao' => 'em_atendimento',
                    'aceito_em' => now(),
                    'operador_id' => $operador?->id ?? $atribuicao->operador_id,
                ]);
            }

            $estadoAnterior = $ocorrencia->status;
            $ocorrencia->update(['status' => 'em_atendimento']);

            OcorrenciaHistorico::create([
                'ocorrencia_id' => $ocorrencia->id,
                'usuario_id' => $operador?->id,
                'estado_anterior' => $estadoAnterior,
                'estado_novo' => 'em_atendimento',
                'observacao' => $observacao ?: "Atendimento aceite pela entidade.",
            ]);

            if ($request) {
                Auditoria::registrar($operador?->id, 'aceitar_atendimento', 'ocorrencias', $ocorrencia->id, $request);
            }

            $this->notificarMudancaEstado($ocorrencia, 'em_atendimento', $operador);

            return $ocorrencia->fresh();
        });
    }

    public function resolver(
        Ocorrencia $ocorrencia,
        string $descricao,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        return DB::transaction(function () use ($ocorrencia, $descricao, $operador, $request) {
            $atribuicao = $ocorrencia->atribuicoes()
                ->where('status_atribuicao', '!=', 'concluida')
                ->latest('id')
                ->first();

            if ($atribuicao) {
                $atribuicao->update([
                    'status_atribuicao' => 'concluida',
                    'concluido_em' => now(),
                ]);
            }

            $estadoAnterior = $ocorrencia->status;
            $ocorrencia->update([
                'status' => 'resolvida',
                'resolvido_em' => now(),
            ]);

            OcorrenciaHistorico::create([
                'ocorrencia_id' => $ocorrencia->id,
                'usuario_id' => $operador?->id,
                'estado_anterior' => $estadoAnterior,
                'estado_novo' => 'resolvida',
                'observacao' => "Resolvida: {$descricao}",
            ]);

            if ($request) {
                Auditoria::registrar($operador?->id, 'resolver', 'ocorrencias', $ocorrencia->id, $request);
            }

            $this->notificarMudancaEstado($ocorrencia, 'resolvida', $operador);

            if ($ocorrencia->usuario_id) {
                Notificacao::create([
                    'usuario_id' => $ocorrencia->usuario_id,
                    'ocorrencia_id' => $ocorrencia->id,
                    'titulo' => "Ocorrência {$ocorrencia->protocolo} resolvida",
                    'mensagem' => "A sua ocorrência foi marcada como resolvida.",
                ]);
            }

            return $ocorrencia->fresh();
        });
    }

    public function registrarObservacao(
        Ocorrencia $ocorrencia,
        string $descricao,
        ?User $operador = null,
        ?Request $request = null
    ): Ocorrencia {
        OcorrenciaHistorico::create([
            'ocorrencia_id' => $ocorrencia->id,
            'usuario_id' => $operador?->id,
            'estado_anterior' => $ocorrencia->status,
            'estado_novo' => $ocorrencia->status,
            'observacao' => $descricao,
        ]);

        if ($request) {
            Auditoria::registrar($operador?->id, 'registrar_observacao', 'ocorrencias', $ocorrencia->id, $request);
        }

        return $ocorrencia->fresh();
    }

    public function atrasadas(?int $entidadeId = null)
    {
        return Ocorrencia::whereIn('status', Ocorrencia::ATIVAS)
            ->whereNotNull('entidade_atual_id')
            ->when($entidadeId, fn ($q) => $q->where('entidade_atual_id', $entidadeId))
            ->get()
            ->filter(fn (Ocorrencia $o) => $o->prazoAtingido());
    }

    public function podeEncaminhar(Ocorrencia $ocorrencia, Entidade $entidade): bool
    {
        return in_array($ocorrencia->status, ['validada', 'em_analise', 'encaminhada', 'em_atendimento', 'pendente'])
            && $entidade->ativo;
    }

    private function notificarEntidade(Ocorrencia $ocorrencia, Entidade $entidade, ?User $operador, string $tipo): void
    {
        $destinatarios = $entidade->usuariosOperadores()
            ->where('estado', 'ativo')
            ->where('id', '!=', $operador?->id)
            ->get();

        foreach ($destinatarios as $user) {
            Notificacao::create([
                'usuario_id' => $user->id,
                'ocorrencia_id' => $ocorrencia->id,
                'titulo' => "Nova ocorrência para {$entidade->nome}",
                'mensagem' => "A ocorrência {$ocorrencia->protocolo} foi encaminhada para a sua entidade. Clique para ver os detalhes.",
                'link' => route('admin.ocorrencias.show', $ocorrencia),
            ]);
        }
    }

    public function notificarMudancaEstado(Ocorrencia $ocorrencia, string $estado, ?User $operador = null): void
    {
        $superAdmins = User::whereHas('papel', fn ($q) => $q->where('nome', 'administrador'))->pluck('id');

        $assuntos = [
            'encaminhada' => "Ocorrência {$ocorrencia->protocolo} foi encaminhada.",
            'em_atendimento' => "Ocorrência {$ocorrencia->protocolo} está em atendimento.",
            'resolvida' => "Ocorrência {$ocorrencia->protocolo} foi resolvida.",
            'critica' => "Nova ocorrência crítica recebida.",
        ];

        $titulo = $assuntos[$estado] ?? "Ocorrência {$ocorrencia->protocolo} atualizada.";

        foreach ($superAdmins as $userId) {
            if ($userId === $operador?->id) continue;
            Notificacao::create([
                'usuario_id' => $userId,
                'ocorrencia_id' => $ocorrencia->id,
                'titulo' => $titulo,
                'mensagem' => "A ocorrência {$ocorrencia->protocolo} mudou para o estado ({$ocorrencia->status_label}).",
            ]);
        }
    }

    public function notificarNovaOcorrencia(Ocorrencia $ocorrencia): void
    {
        $destinatarios = User::whereHas('papel', fn ($q) => $q->whereIn('nome', ['administrador', 'operador_entidade']))
            ->where('id', '!=', $ocorrencia->usuario_id)
            ->get();

        foreach ($destinatarios as $user) {
            Notificacao::create([
                'usuario_id' => $user->id,
                'ocorrencia_id' => $ocorrencia->id,
                'titulo' => $ocorrencia->prioridade === 'critica'
                    ? "🚨 Nova ocorrência crítica — {$ocorrencia->protocolo}"
                    : "Nova ocorrência — {$ocorrencia->protocolo}",
                'mensagem' => "{$ocorrencia->categoria?->nome} registada em " . ($ocorrencia->bairro?->nome ?? 'local não especificado') . ".",
            ]);
        }
    }
}