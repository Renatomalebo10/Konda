@extends('layouts.admin')

@section('titulo', 'Entidades')

@section('content')
<div class="card">
    <div class="card-header flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
        <h2 class="font-semibold text-slate-800">Entidades responsáveis</h2>
        <div class="flex gap-2">
            <a href="{{ route('admin.servicos.index') }}" class="btn-secondary">Serviços</a>
            <a href="{{ route('admin.entidades.create') }}" class="btn-primary">+ Nova entidade</a>
        </div>
    </div>
    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div><input type="text" name="busca" value="{{ request('busca') }}" placeholder="Buscar entidade..." class="input"></div>
            <div>
                <select name="tipo" class="select">
                    <option value="">Todos os tipos</option>
                    <option value="publica" {{ request('tipo') == 'publica' ? 'selected' : '' }}>Pública</option>
                    <option value="privada" {{ request('tipo') == 'privada' ? 'selected' : '' }}>Privada</option>
                    <option value="ong" {{ request('tipo') == 'ong' ? 'selected' : '' }}>ONG</option>
                    <option value="outro" {{ request('tipo') == 'outro' ? 'selected' : '' }}>Outro</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button class="btn-secondary flex-1">Filtrar</button>
                @if(request()->hasAny(['busca','tipo']))
                    <a href="{{ route('admin.entidades.index') }}" class="btn-secondary">Limpar</a>
                @endif
            </div>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table-admin">
            <thead>
                <tr class="border-b border-slate-200">
                    <th>Entidade</th>
                    <th>Tipo</th>
                    <th>Serviços</th>
                    <th>Recebidas</th>
                    <th>Resolvidas</th>
                    <th>Em aberto</th>
                    <th>Tempo médio</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($entidades as $e)
                    @php
                        $est = $estatisticas->get($e->id);
                        $recebidas = $est?->recebidas ?? 0;
                        $resolvidas = $est?->resolvidas ?? 0;
                        $emAberto = $est?->em_aberto ?? 0;
                        $taxa = $recebidas > 0 ? round(($resolvidas / $recebidas) * 100) : 0;
                        $tempo = $est?->tempo_medio_horas;
                    @endphp
                    <tr>
                        <td>
                            <div class="font-medium">{{ $e->nome }}</div>
                            @if($e->endereco)<div class="text-xs text-slate-400">{{ $e->endereco }}</div>@endif
                        </td>
                        <td><span class="badge badge-slate">{{ ucfirst($e->tipo) }}</span></td>
                        <td>{{ $e->servicos_count }}</td>
                        <td>{{ $recebidas }}</td>
                        <td>
                            {{ $resolvidas }}
                            @if($recebidas > 0)
                                <span class="text-xs {{ $taxa >= 70 ? 'text-emerald-600' : ($taxa >= 40 ? 'text-amber-600' : 'text-red-600') }}">({{ $taxa }}%)</span>
                            @endif
                        </td>
                        <td>
                            <span class="{{ $emAberto > 0 ? 'text-red-600 font-semibold' : 'text-emerald-600' }}">{{ $emAberto }}</span>
                        </td>
                        <td>
                            @if($tempo !== null && $tempo !== 0)
                                {{ round($tempo, 1) }} h
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>
                        <td><span class="{{ $e->ativo ? 'badge-green' : 'badge-red' }}">{{ $e->ativo ? 'Ativa' : 'Inativa' }}</span></td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.entidades.edit', $e) }}" class="text-amber-600 text-sm hover:underline">{{ $e->ativo ? 'Editar' : 'Editar' }}</a>
                                @if($e->ativo)
                                    <form method="POST" action="{{ route('admin.entidades.estado', $e) }}" onsubmit="return confirm('Desativar a entidade \'{{ $e->nome }}\'? Ela deixará de receber novas ocorrências. Pode ativá-la novamente depois.')">
                                        @csrf @method('PATCH')
                                        <button class="text-red-600 text-sm hover:underline">Desativar</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.entidades.estado', $e) }}" onsubmit="return confirm('Ativar a entidade \'{{ $e->nome }}\' novamente?')">
                                        @csrf @method('PATCH')
                                        <button class="text-emerald-600 text-sm hover:underline">Ativar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-slate-400 py-8">Nenhuma entidade.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $entidades->links() }}</div>
</div>
@endsection
