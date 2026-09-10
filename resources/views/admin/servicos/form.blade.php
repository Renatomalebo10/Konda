@extends('layouts.admin')

@section('titulo', 'Serviço')

@section('content')
<div class="card max-w-2xl">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">{{ $servico->exists ? 'Editar serviço: ' . $servico->nome : 'Novo serviço' }}</h2>
        <a href="{{ route('admin.servicos.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $servico->exists ? route('admin.servicos.update', $servico) : route('admin.servicos.store') }}" class="space-y-4">
            @csrf
            @if($servico->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Entidade *</label>
                    <select name="entidade_id" class="select" required>
                        @foreach($entidades as $e)
                            <option value="{{ $e->id }}" {{ old('entidade_id', $servico->entidade_id) == $e->id ? 'selected' : '' }}>{{ $e->nome }}</option>
                        @endforeach
                    </select>
                    @error('entidade_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Categoria</label>
                    <select name="categoria_id" class="select">
                        <option value="">Sem categoria</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id }}" {{ old('categoria_id', $servico->categoria_id) == $c->id ? 'selected' : '' }}>{{ $c->nome }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Nome do serviço *</label>
                <input type="text" name="nome" value="{{ old('nome', $servico->nome) }}" class="input" required>
                @error('nome')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label">Descrição</label>
                <textarea name="descricao" class="textarea">{{ old('descricao', $servico->descricao) }}</textarea>
            </div>

            <div>
                <label class="label">Telefone</label>
                <input type="text" name="telefone" value="{{ old('telefone', $servico->telefone) }}" class="input">
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="ativo" value="1" class="rounded" {{ old('ativo', $servico->ativo ?? true) ? 'checked' : '' }}>
                    Serviço ativo
                </label>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.servicos.index') }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
