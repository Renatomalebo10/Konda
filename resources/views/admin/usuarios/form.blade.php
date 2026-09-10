@extends('layouts.admin')

@section('titulo', 'Usuário')

@section('content')
<div class="card max-w-2xl">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">{{ $usuario->exists ? 'Editar usuário: ' . $usuario->name : 'Novo usuário' }}</h2>
        <a href="{{ route('admin.usuarios.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $usuario->exists ? route('admin.usuarios.update', $usuario) : route('admin.usuarios.store') }}"
              x-data="{ papel: '{{ old('papel_id', $usuario->papel_id) }}', papelEntidade: '{{ $papelEntidade?->id ?? '' }}' }"
              class="space-y-4">
            @csrf
            @if($usuario->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nome completo *</label>
                    <input type="text" name="name" value="{{ old('name', $usuario->name) }}" class="input" required>
                    @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Telefone</label>
                    <input type="text" name="telefone" value="{{ old('telefone', $usuario->telefone) }}" class="input">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">E-mail *</label>
                    <input type="email" name="email" value="{{ old('email', $usuario->email) }}" class="input" required>
                    @error('email')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Papel *</label>
                    @if($usuario->exists && $usuario->papel?->nome === 'administrador')
                        <input type="hidden" name="papel_id" value="{{ $usuario->papel_id }}">
                        <input type="text" value="{{ $usuario->papel->nome }}" class="input" disabled>
                        <p class="text-xs text-slate-400 mt-1">O papel deste usuário não pode ser alterado.</p>
                    @else
                        <select name="papel_id" x-model="papel" class="select" required>
                            <option value="{{ $papelEntidade?->id }}" selected>{{ $papelEntidade?->nome }}</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Papel padrão: {{ $papelEntidade?->nome }}.</p>
                    @endif
                    @error('papel_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div x-show="papel == papelEntidade" x-cloak>
                <label class="label">Entidade (opcional)</label>
                <select name="entidade_id" class="select">
                    <option value="">— Sem entidade —</option>
                    @foreach($entidades as $e)
                        <option value="{{ $e->id }}" {{ old('entidade_id', $usuario->entidade_id) == $e->id ? 'selected' : '' }}>{{ $e->nome }}</option>
                    @endforeach
                </select>
                @error('entidade_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                <p class="text-xs text-slate-400 mt-1">Se vincular a uma entidade, o usuário verá apenas as ocorrências dessa entidade.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ $usuario->exists ? 'Nova senha (opcional)' : 'Senha *' }}</label>
                    <input type="password" name="password" class="input" {{ $usuario->exists ? '' : 'required' }}>
                    @error('password')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Confirmar senha</label>
                    <input type="password" name="password_confirmation" class="input" {{ $usuario->exists ? '' : 'required' }}>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.usuarios.index') }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
