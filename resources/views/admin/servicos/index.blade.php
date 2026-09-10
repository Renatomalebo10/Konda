@extends('layouts.admin')

@section('titulo', 'Serviços')

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Serviços das entidades</h2>
        <a href="{{ route('admin.servicos.create') }}" class="btn-primary">+ Novo serviço</a>
    </div>
    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div><input type="text" name="busca" value="{{ request('busca') }}" placeholder="Buscar serviço..." class="input"></div>
            <div>
                <select name="entidade_id" class="select">
                    <option value="">Todas as entidades</option>
                    @foreach($entidades as $e)
                        <option value="{{ $e->id }}" {{ request('entidade_id') == $e->id ? 'selected' : '' }}>{{ $e->nome }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-secondary">Filtrar</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table-admin">
            <thead>
                <tr class="border-b border-slate-200">
                    <th>Serviço</th>
                    <th>Entidade</th>
                    <th>Categoria</th>
                    <th>Telefone</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($servicos as $s)
                    <tr>
                        <td class="font-medium">{{ $s->nome }}</td>
                        <td>{{ $s->entidade?->nome }}</td>
                        <td>{{ $s->categoria?->nome ?? '—' }}</td>
                        <td>{{ $s->telefone ?? '—' }}</td>
                        <td><span class="{{ $s->ativo ? 'badge-green' : 'badge-red' }}">{{ $s->ativo ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.servicos.edit', $s) }}" class="text-amber-600 text-sm hover:underline">Editar</a>
                                <form method="POST" action="{{ route('admin.servicos.destroy', $s) }}" onsubmit="return confirm('Confirmar?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 text-sm hover:underline">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-8">Nenhum serviço.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $servicos->links() }}</div>
</div>
@endsection
