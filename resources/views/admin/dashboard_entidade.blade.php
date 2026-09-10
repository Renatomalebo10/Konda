@extends('layouts.admin')

@section('titulo', 'Painel da Entidade')

@section('content')
<div>
    @php
        $statusLabels = [
            'pendente' => 'Pendente', 'em_analise' => 'Em análise', 'validada' => 'Validada',
            'encaminhada' => 'Encaminhada', 'em_atendimento' => 'Em atendimento',
            'resolvida' => 'Resolvida', 'rejeitada' => 'Rejeitada', 'cancelada' => 'Cancelada',
        ];
        $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green'];
        $estados = ['pendente' => 'badge-amber', 'em_analise' => 'badge-blue', 'validada' => 'badge-blue', 'encaminhada' => 'badge-purple', 'em_atendimento' => 'badge-blue', 'resolvida' => 'badge-green', 'rejeitada' => 'badge-red', 'cancelada' => 'badge-slate'];
    @endphp

    <div class="mb-6">
        <h2 class="text-lg font-semibold text-slate-800">{{ auth()->user()->entidade?->nome }}</h2>
        <p class="text-sm text-slate-500">Ocorrências encaminhadas à sua entidade.</p>
    </div>

    {{-- Cards de indicadores --}}
    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-7 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Recebidas</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ $recebidas }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Novas</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $novas }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Pendentes</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ $pendentes }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Em atendimento</p>
            <p class="text-2xl font-bold text-blue-600 mt-1">{{ $emAtendimento }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Resolvidas</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $resolvidas }}</p>
        </div>
        <div class="card p-4 {{ $atrasadas->count() > 0 ? 'ring-2 ring-red-300' : '' }}">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Atrasadas</p>
            <p class="text-2xl font-bold {{ $atrasadas->count() > 0 ? 'text-red-600' : 'text-slate-800' }} mt-1">{{ $atrasadas->count() }}</p>
        </div>
        <div class="card p-4 {{ $criticas > 0 ? 'ring-2 ring-red-300' : '' }}">
            <p class="text-xs text-slate-500 uppercase tracking-wide">Críticas</p>
            <p class="text-2xl font-bold {{ $criticas > 0 ? 'text-red-600' : 'text-slate-800' }} mt-1">{{ $criticas }}</p>
        </div>
    </div>

    {{-- Estado + tempo médio --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
        <div class="xl:col-span-2 card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Por estado</h2></div>
            <div class="card-body">
                <div class="h-64">
                    <canvas data-chart="doughnut"
                            data-data='{"labels": {{ json_encode(array_values($statusLabels)) }}, "datasets": [{"data": {{ json_encode(array_values(array_replace(array_fill_keys(array_keys($statusLabels), 0), $porStatus->toArray()))) }}, "backgroundColor": ["#94a3b8", "#f59e0b", "#3b82f6", "#8b5cf6", "#06b6d4", "#22c55e", "#ef4444", "#6b7280"]}]}'
                            data-options='{"plugins": {"legend": {"position": "bottom", "labels": {"boxWidth": 12}}}}'></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Tempo médio de resolução</h2></div>
            <div class="card-body flex flex-col items-center justify-center h-64">
                @if($tempoMedio > 0)
                    <p class="text-4xl font-bold text-konda-600">{{ round($tempoMedio) }} h</p>
                    <p class="text-sm text-slate-500 mt-1">média entre o registo e a resolução</p>
                @else
                    <p class="text-sm text-slate-400">Sem ocorrências resolvidas ainda.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Atrasadas --}}
    @if($atrasadas->count() > 0)
    <div class="card mb-6 border-red-200">
        <div class="card-header flex items-center justify-between">
            <h2 class="font-semibold text-red-600">⚠ Ocorrências atrasadas ({{ $atrasadas->count() }})</h2>
            <span class="text-xs text-slate-400">Prazo ultrapassado desde o encaminhamento</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-admin">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th>Protocolo</th>
                        <th>Categoria</th>
                        <th>Prioridade</th>
                        <th>Estado</th>
                        <th>Encaminhada a</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($atrasadas as $o)
                        <tr>
                            <td class="font-mono text-xs">{{ $o->protocolo }}</td>
                            <td>{{ $o->categoria?->nome }}</td>
                            <td><span class="{{ $cores[$o->prioridade] ?? 'badge-slate' }}">{{ $o->prioridade_label }}</span></td>
                            <td><span class="{{ $estados[$o->status] ?? 'badge-slate' }}">{{ $o->status_label }}</span></td>
                            <td class="whitespace-nowrap text-xs">{{ $o->atribuicaoAtual()?->atribuido_em?->diffForHumans() }}</td>
                            <td><a href="{{ route('admin.ocorrencias.show', $o) }}" class="text-konda-600 text-sm font-medium hover:underline">Ver detalhes</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Recentes --}}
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
                            <td><span class="{{ $cores[$o->prioridade] ?? 'badge-slate' }}">{{ $o->prioridade_label }}</span></td>
                            <td><span class="{{ $estados[$o->status] ?? 'badge-slate' }}">{{ $o->status_label }}</span></td>
                            <td class="whitespace-nowrap">{{ $o->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('admin.ocorrencias.show', $o) }}" class="text-konda-600 text-sm font-medium hover:underline">Ver detalhes</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Nenhuma ocorrência encaminhada à sua entidade.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection