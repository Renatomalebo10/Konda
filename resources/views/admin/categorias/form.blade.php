@extends('layouts.admin')

@section('titulo', $categoria->exists ? 'Editar Categoria' : 'Nova Categoria')

@section('content')
<div class="card max-w-2xl">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">{{ $categoria->exists ? 'Editar categoria' : 'Nova categoria' }}</h2>
        <a href="{{ route('admin.categorias.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $categoria->exists ? route('admin.categorias.update', $categoria) : route('admin.categorias.store') }}" class="space-y-4">
            @csrf
            @if($categoria->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nome *</label>
                    <input type="text" name="nome" value="{{ old('nome', $categoria->nome) }}" class="input" required>
                    @error('nome')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Prioridade padrão</label>
                    <select name="prioridade_padrao" class="select">
                        @foreach(App\Models\Ocorrencia::PRIORIDADES as $valor => $label)
                            <option value="{{ $valor }}" {{ old('prioridade_padrao', $categoria->prioridade_padrao) == $valor ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Descrição</label>
                <textarea name="descricao" class="textarea">{{ old('descricao', $categoria->descricao) }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="ativo" value="1" class="rounded" {{ old('ativo', $categoria->ativo ?? true) ? 'checked' : '' }}>
                        Categoria ativa
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.categorias.index') }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
