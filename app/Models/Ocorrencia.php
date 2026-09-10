<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ocorrencia extends Model
{
    use HasFactory;

    protected $fillable = [
        'protocolo',
        'usuario_id',
        'categoria_id',
        'bairro_id',
        'descricao',
        'endereco',
        'latitude',
        'longitude',
        'prioridade',
        'confianca',
        'status',
        'entidade_atual_id',
        'validado_em',
        'resolvido_em',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'validado_em' => 'datetime',
        'resolvido_em' => 'datetime',
    ];

    const STATUS = [
        'pendente' => 'Pendente',
        'em_analise' => 'Em análise',
        'validada' => 'Validada',
        'encaminhada' => 'Encaminhada',
        'em_atendimento' => 'Em atendimento',
        'resolvida' => 'Resolvida',
        'rejeitada' => 'Rejeitada',
        'cancelada' => 'Cancelada',
    ];

    const PRIORIDADES = [
        'critica' => 'Crítica',
        'alta' => 'Alta',
        'media' => 'Média',
        'baixa' => 'Baixa',
    ];

    const CONFINACA = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
        'confirmada' => 'Confirmada',
    ];

    const ATIVAS = ['pendente', 'em_analise', 'validada', 'encaminhada', 'em_atendimento'];
    const EM_ATENDIMENTO = ['encaminhada', 'em_atendimento'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function bairro()
    {
        return $this->belongsTo(Bairro::class);
    }

    public function municipioViaBairro()
    {
        return $this->hasOneThrough(Municipio::class, Bairro::class, 'id', 'id', 'bairro_id', 'municipio_id');
    }

    public function anexos()
    {
        return $this->hasMany(OcorrenciaAnexo::class);
    }

    public function historico()
    {
        return $this->hasMany(OcorrenciaHistorico::class)->orderBy('id');
    }

    public function confirmacoes()
    {
        return $this->hasMany(Confirmacao::class);
    }

    public function atribuicoes()
    {
        return $this->hasMany(Atribuicao::class);
    }

    public function avaliacoes()
    {
        return $this->hasMany(Avaliacao::class);
    }

    public function notificacoes()
    {
        return $this->hasMany(Notificacao::class);
    }

    public function entidadeAtual()
    {
        return $this->belongsTo(Entidade::class, 'entidade_atual_id');
    }

    public function scopeParaEntidade($query, $entidadeId)
    {
        return $query->where('entidade_atual_id', $entidadeId);
    }

    public function scopeAtivas($query)
    {
        return $query->whereIn('status', self::ATIVAS);
    }

    public function prazoHoras(): int
    {
        $prazos = [
            'critica' => (int) \App\Models\Configuracao::get('prazo_critica_horas', 24),
            'alta' => (int) \App\Models\Configuracao::get('prazo_alta_horas', 48),
            'media' => (int) \App\Models\Configuracao::get('prazo_media_horas', 72),
            'baixa' => (int) \App\Models\Configuracao::get('prazo_baixa_horas', 120),
        ];

        return $prazos[$this->prioridade] ?? 72;
    }

    public function prazoAtingido(): bool
    {
        if (! $this->entidade_atual_id || ! in_array($this->status, self::ATIVAS)) {
            return false;
        }

        $atribuicao = $this->atribuicoes()->where('status_atribuicao', '!=', 'concluida')->latest('id')->first();

        return $atribuicao?->atribuido_em?->lt(now()->subHours($this->prazoHoras())) ?? false;
    }

    public function emAtendimentoPorEntidade(): bool
    {
        return $this->entidade_atual_id !== null && in_array($this->status, self::EM_ATENDIMENTO);
    }

    public function atribuicaoAtual()
    {
        return $this->atribuicoes()->latest('id')->first();
    }

    public function enderecoCompleto(): string
    {
        $partes = [];
        if ($this->bairro) {
            $partes[] = $this->bairro->nome;
            if ($this->bairro->municipio) {
                $partes[] = $this->bairro->municipio->nome;
                if ($this->bairro->municipio->provincia) {
                    $partes[] = $this->bairro->municipio->provincia->nome;
                }
            }
        }
        if ($this->endereco) {
            $partes[] = $this->endereco;
        }

        return implode(', ', array_filter($partes));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getPrioridadeLabelAttribute(): string
    {
        return self::PRIORIDADES[$this->prioridade] ?? $this->prioridade;
    }

    public static function consultaPara(?User $user)
    {
        $query = self::query();

        if ($user?->temPermissao('atender_ocorrencias') && $user->entidade_id) {
            $query->where('entidade_atual_id', $user->entidade_id);
        }

        return $query;
    }

    public static function gerarProtocolo(): string
    {
        $data = now();
        $numero = str_pad((self::max('id') ?? 0) + 1, 5, '0', STR_PAD_LEFT);

        return "KON-{$data->format('Ymd')}-{$numero}";
    }
}
