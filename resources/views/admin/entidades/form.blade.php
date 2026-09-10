@extends('layouts.admin')

@section('titulo', 'Entidade')

@section('content')
<div class="card max-w-2xl">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">{{ $entidade->exists ? 'Editar entidade: ' . $entidade->nome : 'Nova entidade' }}</h2>
        <a href="{{ route('admin.entidades.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $entidade->exists ? route('admin.entidades.update', $entidade) : route('admin.entidades.store') }}" class="space-y-4">
            @csrf
            @if($entidade->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nome *</label>
                    <input type="text" name="nome" value="{{ old('nome', $entidade->nome) }}" class="input" required>
                    @error('nome')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Tipo *</label>
                    <select name="tipo" class="select">
                        <option value="publica" {{ old('tipo', $entidade->tipo) == 'publica' ? 'selected' : '' }}>Pública</option>
                        <option value="privada" {{ old('tipo', $entidade->tipo) == 'privada' ? 'selected' : '' }}>Privada</option>
                        <option value="ong" {{ old('tipo', $entidade->tipo) == 'ong' ? 'selected' : '' }}>ONG</option>
                        <option value="outro" {{ old('tipo', $entidade->tipo) == 'outro' ? 'selected' : '' }}>Outro</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Descrição</label>
                <textarea name="descricao" class="textarea">{{ old('descricao', $entidade->descricao) }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Telefone</label>
                    <input type="text" name="telefone" value="{{ old('telefone', $entidade->telefone) }}" class="input">
                </div>
                <div>
                    <label class="label">E-mail</label>
                    <input type="email" name="email" value="{{ old('email', $entidade->email) }}" class="input">
                </div>
            </div>

            <div>
                <label class="label">Endereço</label>
                <input type="text" name="endereco" value="{{ old('endereco', $entidade->endereco) }}" class="input">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Latitude</label>
                    <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $entidade->latitude) }}" class="input">
                </div>
                <div>
                    <label class="label">Longitude</label>
                    <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $entidade->longitude) }}" class="input">
                </div>
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="ativo" value="1" class="rounded" {{ old('ativo', $entidade->ativo ?? true) ? 'checked' : '' }}>
                    Entidade ativa
                </label>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.entidades.index') }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
