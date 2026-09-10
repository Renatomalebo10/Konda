@extends('layouts.admin')

@section('titulo', 'Encaminhar ' . $ocorrencia->protocolo)

@section('content')
<div class="card max-w-2xl">
    <div class="card-header flex items-center justify-between">
        <div>
            <h2 class="font-semibold text-slate-800">Encaminhar ocorrência</h2>
            <p class="text-sm text-slate-500 mt-0.5">Protocolo: <span class="font-mono">{{ $ocorrencia->protocolo }}</span> · {{ $ocorrencia->categoria?->nome }}</p>
        </div>
        <a href="{{ route('admin.ocorrencias.show', $ocorrencia) }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.ocorrencias.encaminhar.store', $ocorrencia) }}" class="space-y-4" x-data="{ entidade: '', servicos: {} }">
            @csrf

            <div>
                <label class="label">Entidade responsável *</label>
                <select name="entidade_id" x-model="entidade" class="select" required>
                    <option value="">Selecione a entidade</option>
                    @foreach($entidades as $e)
                        <option value="{{ $e->id }}">{{ $e->nome }}</option>
                    @endforeach
                </select>
                @error('entidade_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label">Serviço</label>
                <select name="servico_id" class="select">
                    <option value="">Selecione o serviço (opcional)</option>
                    @foreach($entidades as $e)
                        @foreach($e->servicos as $s)
                            <option value="{{ $s->id }}" x-show="entidade == '{{ $e->id }}'">{{ $e->nome }} — {{ $s->nome }}</option>
                        @endforeach
                    @endforeach
                </select>
                @error('servico_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label">Observação</label>
                <textarea name="observacao" class="textarea" placeholder="Observações sobre o encaminhamento...">{{ old('observacao') }}</textarea>
                @error('observacao')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-700">
                <span class="flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    Ao encaminhar, o estado da ocorrência será alterado para <strong>Encaminhada</strong>.
                </span>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.ocorrencias.show', $ocorrencia) }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg> Encaminhar ocorrência
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
