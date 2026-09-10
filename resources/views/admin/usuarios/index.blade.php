@extends('layouts.admin')

@section('titulo', 'Usuários')

@section('content')
<div class="card">
    <div class="card-header flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
        <h2 class="font-semibold text-slate-800">Usuários do sistema</h2>
        <a href="{{ route('admin.usuarios.create') }}" class="btn-primary">+ Novo usuário</a>
    </div>
    <div class="p-4 border-b border-slate-200 bg-slate-50">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div><input type="text" name="busca" value="{{ request('busca') }}" placeholder="Buscar nome ou e-mail..." class="input"></div>
            <div>
                <select name="papel_id" class="select">
                    <option value="">Todos os papéis</option>
                    @foreach($papeis as $p)
                        <option value="{{ $p->id }}" {{ request('papel_id') == $p->id ? 'selected' : '' }}>{{ $p->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button class="btn-secondary flex-1">Filtrar</button>
                @if(request()->hasAny(['busca','papel_id']))
                    <a href="{{ route('admin.usuarios.index') }}" class="btn-secondary">Limpar</a>
                @endif
            </div>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table-admin">
            <thead>
                <tr class="border-b border-slate-200">
                    <th>Usuário</th>
                    <th>Papel</th>
                    <th>Entidade</th>
                    <th>Telefone</th>
                    <th>Último login</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-konda-600 text-white flex items-center justify-center text-xs font-bold">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
                                <div>
                                    <div class="font-medium">{{ $u->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-blue">{{ $u->papel?->nome }}</span></td>
                        <td>{{ $u->entidade?->nome ?? '—' }}</td>
                        <td>{{ $u->telefone ?? '—' }}</td>
                        <td class="whitespace-nowrap text-xs">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Nunca' }}</td>
                        <td><span class="{{ $u->estado === 'ativo' ? 'badge-green' : 'badge-red' }}">{{ $u->estado === 'ativo' ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.usuarios.edit', $u) }}" class="text-amber-600 text-sm hover:underline">Editar</a>
                                <form method="POST" action="{{ route('admin.usuarios.estado', $u) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-{{ $u->estado === 'ativo' ? 'red' : 'green' }}-600 text-sm hover:underline">
                                        {{ $u->estado === 'ativo' ? 'Desativar' : 'Ativar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-400 py-8">Nenhum usuário.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $usuarios->links() }}</div>
</div>
@endsection
