@extends('layouts.admin')

@section('titulo', 'Auditoria')

@section('content')
<div class="card">
    <div class="card-header"><h2 class="font-semibold text-slate-800">Registo de auditoria</h2></div>
    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div><input type="text" name="busca" value="{{ request('busca') }}" placeholder="Buscar ação..." class="input"></div>
            <div>
                <select name="recurso" class="select">
                    <option value="">Todos os recursos</option>
                    @foreach($recursoUnico as $r)
                        <option value="{{ $r }}" {{ request('recurso') == $r ? 'selected' : '' }}>{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div><input type="date" name="data_inicio" value="{{ request('data_inicio') }}" class="input"></div>
            <div><input type="date" name="data_fim" value="{{ request('data_fim') }}" class="input"></div>
            <button class="btn-secondary">Filtrar</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table-admin">
            <thead>
                <tr class="border-b border-slate-200">
                    <th>Data</th>
                    <th>Usuário</th>
                    <th>Ação</th>
                    <th>Recurso</th>
                    <th>IP / Agente</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditorias as $a)
                    <tr>
                        <td class="whitespace-nowrap text-xs">{{ $a->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $a->usuario?->name ?? 'Sistema' }}</td>
                        <td><span class="badge {{ $a->acao === 'eliminar' ? 'badge-red' : ($a->acao === 'criar' ? 'badge-green' : 'badge-blue') }}">{{ $a->acao }}</span></td>
                        <td class="text-xs">{{ $a->recurso }} #{{ $a->recurso_id }}</td>
                        <td class="text-xs text-slate-500 max-w-md truncate" title="{{ $a->user_agent }}">{{ $a->ip ?? '' }} {{ $a->user_agent ? '· ' . \Illuminate\Support\Str::limit($a->user_agent, 40) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-400 py-8">Sem registos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $auditorias->links() }}</div>
</div>
@endsection