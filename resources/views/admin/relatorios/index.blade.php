@extends('layouts.admin')

@section('titulo', 'Relatórios')

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Relatórios de ocorrências</h2>
        <a href="{{ route('admin.relatorios.exportar', request()->query()) }}" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg> Exportar
        </a>
    </div>

    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div><label class="label">De</label><input type="date" name="data_inicio" value="{{ request('data_inicio') }}" class="input"></div>
            <div><label class="label">Até</label><input type="date" name="data_fim" value="{{ request('data_fim') }}" class="input"></div>
            <div>
                <label class="label">Município</label>
                <select name="municipio_id" class="select">
                    <option value="">Todos</option>
                    @foreach($filtros['municipios'] as $m)
                        <option value="{{ $m->id }}" {{ request('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Categoria</label>
                <select name="categoria_id" class="select">
                    <option value="">Todas</option>
                    @foreach($filtros['categorias'] as $c)
                        <option value="{{ $c->id }}" {{ request('categoria_id') == $c->id ? 'selected' : '' }}>{{ $c->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Prioridade</label>
                <select name="prioridade" class="select">
                    <option value="">Todas</option>
                    @foreach(App\Models\Ocorrencia::PRIORIDADES as $valor => $label)
                        <option value="{{ $valor }}" {{ request('prioridade') == $valor ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Estado</label>
                <select name="status" class="select">
                    <option value="">Todos</option>
                    @foreach(App\Models\Ocorrencia::STATUS as $valor => $label)
                        <option value="{{ $valor }}" {{ request('status') == $valor ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 lg:col-span-6 flex gap-2">
                <button class="btn-secondary">Aplicar filtros</button>
                @if(request()->hasAny(['data_inicio','data_fim','municipio_id','categoria_id','prioridade','status']))
                    <a href="{{ route('admin.relatorios.index') }}" class="btn-secondary">Limpar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 p-4">
        <div class="card-stat"><div class="text-slate-500 text-xs">Total</div><div class="text-2xl font-bold text-slate-800">{{ $total }}</div></div>
        <div class="card-stat"><div class="text-slate-500 text-xs">Resolvidas</div><div class="text-2xl font-bold text-green-600">{{ $resolvidas }}</div></div>
        <div class="card-stat"><div class="text-slate-500 text-xs">Pendentes</div><div class="text-2xl font-bold text-amber-600">{{ $pendentes }}</div></div>
        <div class="card-stat"><div class="text-slate-500 text-xs">Críticas</div><div class="text-2xl font-bold text-red-600">{{ $criticas }}</div></div>
        <div class="card-stat"><div class="text-slate-500 text-xs">Taxa resolução</div><div class="text-2xl font-bold text-konda-600">{{ $taxaResolucao }}%</div></div>
        <div class="card-stat"><div class="text-slate-500 text-xs">Tempo médio</div><div class="text-2xl font-bold text-slate-800">{{ $tempoMedio > 0 ? number_format($tempoMedio, 1) . 'h' : '—' }}</div></div>
    </div>

    <div class="p-4 border-t border-slate-200 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div>
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Por categoria</h3>
            <div class="space-y-2">
                @forelse($porCategoria as $c)
                    @php $max = $porCategoria->max('total'); @endphp
                    <div>
                        <div class="flex justify-between text-sm mb-1"><span>{{ $c->nome }}</span><span class="font-medium">{{ $c->total }}</span></div>
                        <div class="h-2 rounded bg-slate-100"><div class="h-2 rounded bg-konda-500" style="width: {{ $max ? round($c->total / $max * 100) : 0 }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Sem dados.</p>
                @endforelse
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Por município</h3>
            <div class="space-y-2">
                @forelse($porMunicipio as $m)
                    @php $max = $porMunicipio->max('total'); @endphp
                    <div>
                        <div class="flex justify-between text-sm mb-1"><span>{{ $m->nome }}</span><span class="font-medium">{{ $m->total }}</span></div>
                        <div class="h-2 rounded bg-slate-100"><div class="h-2 rounded bg-amber-500" style="width: {{ $max ? round($m->total / $max * 100) : 0 }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Sem dados.</p>
                @endforelse
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Por estado</h3>
            <div class="space-y-2">
                @forelse($porStatus as $estado => $count)
                    @php $max = $porStatus->max(); @endphp
                    @php $cores = ['pendente' => 'bg-amber-500', 'em_analise' => 'bg-blue-500', 'validada' => 'bg-blue-500', 'encaminhada' => 'bg-purple-500', 'em_atendimento' => 'bg-blue-500', 'resolvida' => 'bg-green-500', 'rejeitada' => 'bg-red-500', 'cancelada' => 'bg-slate-400']; @endphp
                    <div>
                        <div class="flex justify-between text-sm mb-1"><span>{{ App\Models\Ocorrencia::STATUS[$estado] ?? $estado }}</span><span class="font-medium">{{ $count }}</span></div>
                        <div class="h-2 rounded bg-slate-100"><div class="h-2 rounded {{ $cores[$estado] ?? 'bg-slate-400' }}" style="width: {{ $max ? round($count / $max * 100) : 0 }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Sem dados.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="p-4 border-t border-slate-200">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-slate-700">Ocorrências ({{ $total }})</h3>
            <a href="{{ route('admin.relatorios.exportar', request()->query()) }}" class="text-xs text-konda-600 hover:underline flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Exportar todas (CSV)
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-admin">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th>Protocolo</th>
                        <th>Categoria</th>
                        <th>Prioridade</th>
                        <th>Estado</th>
                        <th>Local</th>
                        <th>Data</th>
                        <th class="text-right">Relatório</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($queryFiltrada as $o)
                        <tr>
                            <td><a href="{{ route('admin.ocorrencias.show', $o) }}" class="text-konda-600 font-medium hover:underline">{{ $o->protocolo }}</a></td>
                            <td>{{ $o->categoria?->nome }}</td>
                            <td>
                                @php $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green']; @endphp
                                <span class="{{ $cores[$o->prioridade] ?? 'badge-slate' }}">{{ $o->prioridade_label }}</span>
                            </td>
                            <td><span class="badge badge-slate">{{ $o->status_label }}</span></td>
                            <td class="text-xs">{{ $o->bairro?->municipio?->nome ? $o->bairro->municipio->nome . ' — ' . $o->bairro->nome : $o->bairro?->nome }}</td>
                            <td class="text-xs whitespace-nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.ocorrencias.relatorio', $o) }}" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-konda-600 text-white hover:bg-konda-700 transition-colors" title="Gerar relatório PDF">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Nenhuma ocorrência encontrada com os filtros selecionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pt-4">{{ $queryFiltrada->links() }}</div>
    </div>
</div>
@endsection