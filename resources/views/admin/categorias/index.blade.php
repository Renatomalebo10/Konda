@extends('layouts.admin')

@section('titulo', 'Categorias')

@section('content')
<div class="card">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Categorias de ocorrências</h2>
        <a href="{{ route('admin.categorias.create') }}" class="btn-primary">+ Nova categoria</a>
    </div>
    <div class="overflow-x-auto">
        <table class="table-admin">
            <thead>
                <tr class="border-b border-slate-200">
                    <th></th>
                    <th>Nome</th>
                    <th>Prioridade padrão</th>
                    <th>Ocorrências</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($categorias as $c)
                    <tr>
                        <td>
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-konda-100 text-konda-700 text-sm font-bold">{{ strtoupper(substr($c->nome, 0, 1)) }}</span>
                        </td>
                        <td>
                            <div class="font-medium">{{ $c->nome }}</div>
                            @if($c->descricao)<div class="text-xs text-slate-400">{{ $c->descricao }}</div>@endif
                        </td>
                        <td>
                            @php $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green']; @endphp
                            <span class="{{ $cores[$c->prioridade_padrao] ?? 'badge-slate' }}">{{ App\Models\Ocorrencia::PRIORIDADES[$c->prioridade_padrao] ?? $c->prioridade_padrao }}</span>
                        </td>
                        <td>{{ $c->ocorrencias_count }}</td>
                        <td><span class="{{ $c->ativo ? 'badge-green' : 'badge-red' }}">{{ $c->ativo ? 'Ativa' : 'Desativada' }}</span></td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.categorias.edit', $c) }}" class="text-amber-600 text-sm hover:underline">Editar</a>
                                <form method="POST" action="{{ route('admin.categorias.destroy', $c) }}" onsubmit="return confirm('Confirmar?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 text-sm hover:underline">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-8">Nenhuma categoria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $categorias->links() }}</div>
</div>
@endsection
