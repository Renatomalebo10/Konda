<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Relatório {{ $ocorrencia->protocolo }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #1e293b; margin: 0; }

        .cap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #0e7490;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .cap-logo {
            font-size: 22px;
            font-weight: 900;
            color: #0e7490;
            letter-spacing: 1px;
        }
        .cap-logo small { display: block; font-size: 10px; font-weight: 600; color: #64748b; letter-spacing: 3px; }
        .cap-infos { text-align: right; font-size: 10px; color: #64748b; line-height: 1.5; }

        h1 { font-size: 16px; margin: 0 0 2px; color: #0f172a; }
        .titulo-obs { font-size: 11px; color: #64748b; margin: 0 0 16px; }

        .chips { display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
        .chip {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
        }
        .chip b { color: #0f172a; font-weight: 800; }
        .chip-critica { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .chip-alta { background: #ffedd5; color: #9a3412; border-color: #fed7aa; }
        .chip-media { background: #fef9c3; color: #854d0e; border-color: #fde047; }
        .chip-baixa { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .chip-resolvida, .chip-concluida { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .chip-pendente { background: #fffbeb; color: #92400e; border-color: #fde68a; }
        .chip-em_analise, .chip-validada, .chip-em_atendimento, .chip-aceita { background: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
        .chip-encaminhada { background: #f3e8ff; color: #6b21a8; border-color: #e9d5ff; }
        .chip-rejeitada, .chip-cancelada { background: #fee2e2; color: #991b1b; border-color: #fecaca; }

        h2.seccao {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #0e7490;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 22px 0 10px;
        }
        .grid { width: 100%; }
        .grid td { vertical-align: top; padding: 3px 0; }
        .grid td:first-child { width: 34%; color: #64748b; font-size: 11px; }
        .grid td:last-child { color: #0f172a; font-weight: 600; font-size: 11.5px; }

        .descricao {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0e7490;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 11.5px;
            line-height: 1.6;
            color: #334155;
            white-space: pre-line;
        }

        .fotos { width: 100%; }
        .foto-td { width: 50%; padding: 4px; vertical-align: top; }
        .foto {
            border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;
            background: #f8fafc; text-align: center;
        }
        .foto img { width: 100%; max-height: 260px; object-fit: cover; }
        .foto-label {
            padding: 4px 8px; font-size: 9px; color: #64748b;
            border-top: 1px solid #e2e8f0; background: #fff;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        .timeline { width: 100%; border-collapse: collapse; }
        .timeline th {
            background: #164e63; color: #fff; text-align: left;
            padding: 6px 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .timeline td {
            border-bottom: 1px solid #e2e8f0; padding: 6px 8px;
            font-size: 10.5px; vertical-align: top;
        }
        .timeline tr:nth-child(even) td { background: #f8fafc; }
        .obs { color: #64748b; font-style: italic; }

        .quadro {
            background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 6px;
            padding: 10px 12px; margin-bottom: 10px; font-size: 11px;
        }
        .quadro .rotulo { color: #0369a1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; }

        .estados { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .estados td {
            text-align: center; font-size: 9px; color: #94a3b8;
            padding: 10px 4px 4px;
            border-top: 3px solid #e2e8f0;
        }
        .estados td.ativo {
            color: #0e7490; font-weight: 700;
            border-top-color: #0e7490;
        }
        .estados td .data { display: block; font-weight: 600; color: #334155; font-size: 9px; margin-top: 2px; }

        .rodape {
            position: fixed; bottom: -24px; left: 0; right: 0;
            border-top: 1px solid #e2e8f0; padding-top: 6px;
            text-align: center; font-size: 9px; color: #94a3b8; line-height: 1.5;
        }
        .rodape b { color: #0e7490; }
        .sem-dados { color: #94a3b8; font-style: italic; }
    </style>
</head>
<body>
    {{-- Cabeçalho --}}
    <div class="cap">
        <div>
            <div class="cap-logo">KONDA<small>SISTEMA DE GESTÃO DE OCORRÊNCIAS PÚBLICAS</small></div>
        </div>
        <div class="cap-infos">
            <div><b style="color:#0f172a;font-size:14px;">Relatório de Ocorrência</b></div>
            <div>Data de emissão: {{ now()->setTimezone('Africa/Luanda')->format('d/m/Y H:i') }}</div>
            <div>Gerado por: Sistema KONDA</div>
        </div>
    </div>
    <p class="titulo-obs">Detalhes da ocorrência e histórico de atendimento.</p>

    {{-- Chips de identificação --}}
    <div class="chips">
        <span class="chip"><b>Protocolo:</b> {{ $ocorrencia->protocolo }}</span>
        <span class="chip"><b>Categoria:</b> {{ $ocorrencia->categoria?->nome ?? '—' }}</span>
        <span class="chip chip-{{ $ocorrencia->prioridade }}"><b>Prioridade:</b> {{ $ocorrencia->prioridade_label }}</span>
        <span class="chip chip-{{ $ocorrencia->status }}"><b>Estado:</b> {{ $ocorrencia->status_label }}</span>
    </div>

    {{-- Informações Gerais --}}
    <h2 class="seccao">Informações Gerais</h2>
    <table class="grid">
        <tr>
            <td>Descrição da ocorrência</td>
            <td><div class="descricao">{{ $ocorrencia->descricao }}</div></td>
        </tr>
        <tr>
            <td>Data de criação</td>
            <td>{{ $ocorrencia->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Data de validação</td>
            <td>{{ $ocorrencia->validado_em?->format('d/m/Y H:i') ?? '—' }}</td>
        </tr>
        <tr>
            <td>Data de resolução</td>
            <td>{{ $ocorrencia->resolvido_em?->format('d/m/Y H:i') ?? '—' }}</td>
        </tr>
        <tr>
            <td>Confiança da localização</td>
            <td>{{ is_string($ocorrencia->confianca) ? ucfirst($ocorrencia->confianca) : $ocorrencia->confianca }}</td>
        </tr>
    </table>

    {{-- Localização --}}
    <h2 class="seccao">Localização</h2>
    <table class="grid">
        <tr>
            <td>Província</td>
            <td>{{ $ocorrencia->bairro?->municipio?->provincia?->nome ?? '—' }}</td>
        </tr>
        <tr>
            <td>Município</td>
            <td>{{ $ocorrencia->bairro?->municipio?->nome ?? '—' }}</td>
        </tr>
        <tr>
            <td>Bairro</td>
            <td>{{ $ocorrencia->bairro?->nome ?? '—' }}</td>
        </tr>
        <tr>
            <td>Endereço</td>
            <td>{{ $ocorrencia->endereco ?? '—' }}</td>
        </tr>
        <tr>
            <td>Coordenadas (Lat, Lon)</td>
            <td>{{ $ocorrencia->latitude && $ocorrencia->longitude ? number_format($ocorrencia->latitude, 6) . ', ' . number_format($ocorrencia->longitude, 6) : '—' }}</td>
        </tr>
    </table>

    {{-- Fotografias / Anexos --}}
    @php $anexosImagens = $anexosImagens ?? collect(); @endphp
    @if($anexosImagens->where('dados_imagem', '!=', null)->count() > 0)
        <h2 class="seccao">Fotografias da Ocorrência</h2>
        <table class="fotos">
            @foreach($anexosImagens->where('dados_imagem', '!=', null)->values()->chunk(2) as $linha)
                <tr>
                    @foreach($linha as $foto)
                        <td class="foto-td">
                            <div class="foto">
                                <img src="{{ $foto->dados_imagem }}" alt="{{ $foto->nome_original }}">
                                <div class="foto-label">{{ $foto->nome_original }}</div>
                            </div>
                        </td>
                    @endforeach
                    @if($linha->count() === 1)
                        <td class="foto-td"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    {{-- Encaminhamento --}}
    <h2 class="seccao">Encaminhamento</h2>
    @forelse($ocorrencia->atribuicoes as $atrib)
        <div class="quadro">
            <table class="grid">
                <tr>
                    <td>Entidade responsável</td>
                    <td>{{ $atrib->entidade?->nome ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Serviço</td>
                    <td>{{ $atrib->servico?->nome ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Operador que encaminhou</td>
                    <td>{{ $atrib->operador?->name ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Data do encaminhamento</td>
                    <td>{{ $atrib->atribuido_em?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
                <tr>
                    <td>Observação</td>
                    <td>{{ $atrib->observacao ?? '—' }}</td>
                </tr>
            </table>
        </div>
    @empty
        <p class="sem-dados">Nenhum encaminhamento realizado.</p>
    @endforelse

    {{-- Histórico --}}
    <h2 class="seccao">Histórico da Ocorrência</h2>
    <table class="timeline">
        <thead>
            <tr>
                <th style="width:18%;">Data</th>
                <th style="width:20%;">Autor</th>
                <th style="width:22%;">Estado</th>
                <th>Observação</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ocorrencia->historico as $h)
                <tr>
                    <td>{{ $h->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $h->usuario?->name ?? 'Sistema' }}</td>
                    <td>
                        @if($h->estado_anterior)
                            <span style="color:#64748b;">{{ $h->estado_anterior_label }}</span> →
                        @endif
                        <b>{{ $h->estado_novo_label }}</b>
                    </td>
                    <td class="obs">{{ $h->observacao }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="sem-dados">Sem histórico registado.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Linha do tempo de estados --}}
    <h2 class="seccao">Percurso da Ocorrência</h2>
    <table class="estados">
        <tr>
            @php
                $estadosLinha = ['pendente' => 'Criada', 'validada' => 'Validada', 'encaminhada' => 'Encaminhada', 'em_atendimento' => 'Em atendimento', 'resolvida' => 'Resolvida'];
                $posicoes = [
                    'pendente' => ['pendente'],
                    'em_analise' => ['pendente'],
                    'validada' => ['pendente', 'validada'],
                    'encaminhada' => ['pendente', 'validada', 'encaminhada'],
                    'em_atendimento' => ['pendente', 'validada', 'encaminhada', 'em_atendimento'],
                    'resolvida' => ['pendente', 'validada', 'encaminhada', 'em_atendimento', 'resolvida'],
                    'rejeitada' => ['pendente'],
                    'cancelada' => ['pendente'],
                ];
                $atingidos = $posicoes[$ocorrencia->status] ?? ['pendente'];
                $datas = [];
                foreach (['pendente' => 'created_at', 'validada' => 'validado_em', 'resolvida' => 'resolvido_em'] as $estado => $col) {
                    if ($ocorrencia->$col) $datas[$estado] = $ocorrencia->$col->format('d/m H:i');
                }
                if ($enc = $ocorrencia->atribuicoes()->whereNotNull('atribuido_em')->first()) {
                    $datas['encaminhada'] = $enc->atribuido_em->format('d/m H:i');
                }
                if ($at = $ocorrencia->atribuicoes()->whereNotNull('aceito_em')->first()) {
                    $datas['em_atendimento'] = $at->aceito_em->format('d/m H:i');
                }
            @endphp
            @foreach($estadosLinha as $estadoValor => $estadoLabel)
                <td class="{{ in_array($estadoValor, $atingidos) ? 'ativo' : '' }}">
                    {{ $estadoLabel }}
                    @if(isset($datas[$estadoValor]))
                        <span class="data">{{ $datas[$estadoValor] }}</span>
                    @endif
                </td>
            @endforeach
        </tr>
    </table>

    <div class="rodape">
        Este relatório foi gerado automaticamente pelo sistema <b>KONDA</b> e contém informação compilada a partir
        do registo da ocorrência <b>{{ $ocorrencia->protocolo }}</b>. Para verificar a autenticidade do documento,
        contacte a equipa de suporte através do portal
        <b>www.konda.ao</b>.
    </div>
</body>
</html>