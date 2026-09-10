@extends('layouts.admin')

@section('titulo', 'Ocorrências')

@section('content')
<div class="card">
    <div class="card-header flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
        <h2 class="font-semibold text-slate-800">Lista de ocorrências</h2>
    </div>

    {{-- Filtros --}}
    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <input type="text" name="busca" value="{{ request('busca') }}" placeholder="Buscar protocolo, endereço..." class="input">
            </div>
            <div>
                <select name="status" class="select">
                    <option value="">Todos os estados</option>
                    @foreach(App\Models\Ocorrencia::STATUS as $valor => $label)
                        <option value="{{ $valor }}" {{ request('status') == $valor ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="prioridade" class="select">
                    <option value="">Todas as prioridades</option>
                    @foreach(App\Models\Ocorrencia::PRIORIDADES as $valor => $label)
                        <option value="{{ $valor }}" {{ request('prioridade') == $valor ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="categoria_id" class="select">
                    <option value="">Todas as categorias</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat->id }}" {{ request('categoria_id') == $cat->id ? 'selected' : '' }}>{{ $cat->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-secondary flex-1">Filtrar</button>
                @if(request()->hasAny(['busca','status','prioridade','categoria_id']))
                    <a href="{{ route('admin.ocorrencias.index') }}" class="btn-secondary">Limpar</a>
                @endif
            </div>
        </form>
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
                @forelse($ocorrencias as $o)
                    <tr>
                        <td class="font-mono text-xs">{{ $o->protocolo }}</td>
                        <td><x-categoria-badge :categoria="$o->categoria" /></td>
                        <td>{{ $o->bairro?->nome ?? $o->endereco ?? '—' }}</td>
                        <td>
                            @php $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green']; @endphp
                            <span class="{{ $cores[$o->prioridade] ?? 'badge-slate' }}">{{ $o->prioridade_label }}</span>
                        </td>
                        <td>
                            @php $estados = ['pendente' => 'badge-amber', 'em_analise' => 'badge-blue', 'validada' => 'badge-blue', 'encaminhada' => 'badge-purple', 'em_atendimento' => 'badge-blue', 'resolvida' => 'badge-green', 'rejeitada' => 'badge-red', 'cancelada' => 'badge-slate']; @endphp
                            <span class="{{ $estados[$o->status] ?? 'badge-slate' }}">{{ $o->status_label }}</span>
                        </td>
                        <td class="whitespace-nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.ocorrencias.show', $o) }}" class="text-konda-600 text-sm font-medium hover:underline">Ver</a>
                                @can('gerir-ocorrencias')
                                    <a href="{{ route('admin.ocorrencias.edit', $o) }}" class="text-amber-600 text-sm hover:underline">Editar</a>
                                @endcan
                                @can('visualizar-relatorios')
                                    <a href="{{ route('admin.ocorrencias.relatorio', $o) }}" class="text-emerald-600 text-sm hover:underline" title="Gerar relatório PDF">Relatório</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-400 py-8">Nenhuma ocorrência encontrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-200">
        {{ $ocorrencias->links() }}
    </div>
</div>
@endsection
