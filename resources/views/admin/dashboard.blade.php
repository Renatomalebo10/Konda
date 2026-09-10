@extends('layouts.admin')

@section('titulo', 'Dashboard')

@section('content')
<div x-data="{ periodo: '30' }">
    @php
        $charts = [
            'categorias' => (object) [
                'labels' => $porCategoria->pluck('nome'),
                'data' => $porCategoria->pluck('total'),
            ],
            'municipios' => (object) [
                'labels' => $porMunicipio->pluck('nome'),
                'data' => $porMunicipio->pluck('total'),
            ],
            'evolucao' => (object) [
                'labels' => array_keys($evolucao),
                'data' => array_values($evolucao),
            ],
        ];
        $statusLabels = [
            'pendente' => 'Pendente', 'em_analise' => 'Em análise', 'validada' => 'Validada',
            'encaminhada' => 'Encaminhada', 'em_atendimento' => 'Em atendimento',
            'resolvida' => 'Resolvida', 'rejeitada' => 'Rejeitada', 'cancelada' => 'Cancelada',
        ];
    @endphp

    {{-- Cards indicadores --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 uppercase tracking-wide">Total</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($total, 0, ',', '.') }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-konda-100 text-konda-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 uppercase tracking-wide">Hoje</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ $hoje }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 uppercase tracking-wide">Pendentes</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ $pendentes + $emAnalise }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 uppercase tracking-wide">Em tratamento</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ $validadas + $encaminhadas + $emAtendimento }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
            </div>
        </div>
        <div class="card p-4 {{ $criticas > 0 ? 'ring-2 ring-red-300' : '' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 uppercase tracking-wide">Críticas</p>
                    <p class="text-2xl font-bold {{ $criticas > 0 ? 'text-red-600' : 'text-slate-800' }} mt-1">{{ $criticas }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-red-100 text-red-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Resolvidas</p>
            <div class="flex items-end gap-2 mt-1">
                <p class="text-2xl font-bold text-emerald-600">{{ $resolvidas }}</p>
                <span class="text-xs text-slate-400 mb-1">/ {{ $total }}</span>
            </div>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Taxa de resolução</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ $taxaResolucao }}%</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Tempo médio</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ $tempoMedio ? number_format(round($tempoMedio / 24, 1), 1) : 0 }}<span class="text-sm text-slate-400"> dias</span></p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Encaminhadas</p>
            <p class="text-2xl font-bold text-konda-600 mt-1">{{ $encaminhadas }}</p>
        </div>
    </div>

    {{-- Gráfico de evolução --}}
    <div class="card mb-6">
        <div class="card-header flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Evolução de ocorrências</h2>
            <div class="flex gap-1">
                @foreach(['7' => '7 dias', '30' => '30 dias', '90' => '3 meses', '180' => '6 meses', '365' => '1 ano'] as $valor => $label)
                    <a href="?periodo={{ $valor }}" class="px-2 py-1 rounded text-xs {{ (int)($periodo ?? '') === (int)$valor ? 'bg-konda-600 text-white' : 'text-slate-500 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="card-body">
            <div class="h-64">
                <canvas data-chart="line"
                        data-data='{"labels": {{ json_encode($charts['evolucao']->labels) }}, "datasets": [{"label": "Ocorrências", "data": {{ json_encode($charts['evolucao']->data) }}, "borderColor": "#3563f4", "backgroundColor": "rgba(53,99,244,0.1)", "fill": true, "tension": 0.3}]}'
                        data-options='{"scales": {"y": {"beginAtZero": true, "ticks": {"precision": 0}}}}'></canvas>
            </div>
        </div>
    </div>

    {{-- Por estado --}}
    <div class="card mb-6">
        <div class="card-header">
            <h2 class="font-semibold text-slate-800">Por estado</h2>
        </div>
        <div class="card-body">
            <div class="h-72">
                <canvas data-chart="doughnut"
                        data-data='{"labels": {{ json_encode(array_values($statusLabels)) }}, "datasets": [{"data": {{ json_encode(array_values(array_replace(array_fill_keys(array_keys($statusLabels), 0), $porStatus->toArray()))) }}, "backgroundColor": ["#94a3b8", "#f59e0b", "#3b82f6", "#8b5cf6", "#06b6d4", "#22c55e", "#ef4444", "#6b7280"]}]}'
                        data-options='{"plugins": {"legend": {"position": "bottom", "labels": {"boxWidth": 12}}}}'></canvas>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Por categoria</h2></div>
            <div class="card-body">
                <div class="h-64">
                    <canvas data-chart="bar"
                            data-data='{"labels": {{ json_encode($charts['categorias']->labels) }}, "datasets": [{"label": "Ocorrências", "data": {{ json_encode($charts['categorias']->data) }}, "backgroundColor": "#3563f4"}]}'
                            data-options='{"indexAxis": "y", "plugins": {"legend": {"display": false}}, "scales": {"x": {"ticks": {"precision": 0}}}}'></canvas>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Por município</h2></div>
            <div class="card-body">
                <div class="h-64">
                    <canvas data-chart="bar"
                            data-data='{"labels": {{ json_encode($charts['municipios']->labels) }}, "datasets": [{"label": "Ocorrências", "data": {{ json_encode($charts['municipios']->data) }}, "backgroundColor": "#ea580c"}]}'
                            data-options='{"indexAxis": "y", "plugins": {"legend": {"display": false}}, "scales": {"x": {"ticks": {"precision": 0}}}}'></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Desempenho das entidades --}}
    <div class="card mb-6">
        <div class="card-header flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Desempenho das entidades</h2>
            <a href="{{ route('admin.entidades.index') }}" class="text-sm text-konda-600 hover:underline">Ver entidades →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-admin">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th>Entidade</th>
                        <th>Em aberto</th>
                        <th>Em atraso (+48h)</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entidadeAtrasos as $a)
                        <tr>
                            <td class="font-medium">{{ $a->nome }}</td>
                            <td>{{ $a->em_aberto }}</td>
                            <td>
                                <span class="{{ $a->atrasadas > 0 ? 'text-red-600 font-semibold' : 'text-emerald-600' }}">
                                    {{ $a->atrasadas }}
                                </span>
                            </td>
                            <td>
                                <span class="{{ $a->ativo ? 'badge-green' : 'badge-red' }}">{{ $a->ativo ? 'Ativa' : 'Inativa' }}</span>
                            </td>
                            <td><a href="{{ route('admin.entidades.edit', $a->id) }}" class="text-sm text-konda-600 hover:underline">Gerir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-slate-400 py-6">Nenhuma ocorrência encaminhada às entidades.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Ocorrências recentes --}}
    <div class="card">
        <div class="card-header flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Ocorrências recentes</h2>
            <a href="{{ route('admin.ocorrencias.index') }}" class="text-sm text-konda-600 hover:underline">Ver todas →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-admin">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th>Protocolo</th>
                        <th>Categoria</th>
                        <th>Local</th>
                        <th>Prioridade</th>
                        <th>Estado</th>
                        <th>Data</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentes as $o)
                        <tr>
                            <td class="font-mono text-xs">{{ $o->protocolo }}</td>
                            <td><x-categoria-badge :categoria="$o->categoria" /></td>
                            <td>{{ $o->bairro?->nome ?? $o->endereco ?? '—' }}</td>
                            <td>
                                @php
                                    $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green'];
                                @endphp
                                <span class="{{ $cores[$o->prioridade] ?? 'badge-slate' }}">{{ $o->prioridade_label }}</span>
                            </td>
                            <td>
                                @php
                                    $estados = ['pendente' => 'badge-amber', 'em_analise' => 'badge-blue', 'validada' => 'badge-blue', 'encaminhada' => 'badge-purple', 'em_atendimento' => 'badge-blue', 'resolvida' => 'badge-green', 'rejeitada' => 'badge-red', 'cancelada' => 'badge-slate'];
                                @endphp
                                <span class="{{ $estados[$o->status] ?? 'badge-slate' }}">{{ $o->status_label }}</span>
                            </td>
                            <td class="whitespace-nowrap">{{ $o->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('admin.ocorrencias.show', $o) }}" class="text-konda-600 text-sm font-medium hover:underline">Ver detalhes</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Nenhuma ocorrência encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
