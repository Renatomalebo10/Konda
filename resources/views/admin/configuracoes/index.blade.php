@extends('layouts.admin')

@section('titulo', 'Configurações')

@section('content')
<div class="card max-w-2xl">
    <div class="card-header"><h2 class="font-semibold text-slate-800">Configurações do sistema</h2></div>
    <div class="card-body">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 mb-4 text-sm">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.configuracoes.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="label">Nome do sistema *</label>
                <input type="text" name="nome_sistema" value="{{ old('nome_sistema', $configuracoes['nome_sistema']) }}" class="input" required>
                @error('nome_sistema')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">E-mail de contacto</label>
                    <input type="email" name="email_contacto" value="{{ old('email_contacto', $configuracoes['email_contacto']) }}" class="input">
                </div>
                <div>
                    <label class="label">Telefone de contacto</label>
                    <input type="text" name="telefone_contacto" value="{{ old('telefone_contacto', $configuracoes['telefone_contacto']) }}" class="input">
                </div>
            </div>

            <div>
                <label class="label">Endereço do sistema</label>
                <input type="text" name="endereco_sistema" value="{{ old('endereco_sistema', $configuracoes['endereco_sistema']) }}" class="input">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Limite de anexo (MB)</label>
                    <input type="number" name="limite_anexo_mb" value="{{ old('limite_anexo_mb', $configuracoes['limite_anexo_mb']) }}" class="input" min="1" max="100">
                </div>
                <div>
                    <label class="label">Paginação padrão</label>
                    <input type="number" name="paginacao_padrao" value="{{ old('paginacao_padrao', $configuracoes['paginacao_padrao']) }}" class="input" min="5" max="100">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-200">
                <h3 class="font-semibold text-sm text-slate-700 mb-2">Prazos de atendimento (horas) — ocorrências atrasadas</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label class="label">Crítica</label>
                        <input type="number" name="prazo_critica_horas" value="{{ old('prazo_critica_horas', $configuracoes['prazo_critica_horas']) }}" class="input" min="1" max="720">
                    </div>
                    <div>
                        <label class="label">Alta</label>
                        <input type="number" name="prazo_alta_horas" value="{{ old('prazo_alta_horas', $configuracoes['prazo_alta_horas']) }}" class="input" min="1" max="1440">
                    </div>
                    <div>
                        <label class="label">Média</label>
                        <input type="number" name="prazo_media_horas" value="{{ old('prazo_media_horas', $configuracoes['prazo_media_horas']) }}" class="input" min="1" max="2160">
                    </div>
                    <div>
                        <label class="label">Baixa</label>
                        <input type="number" name="prazo_baixa_horas" value="{{ old('prazo_baixa_horas', $configuracoes['prazo_baixa_horas']) }}" class="input" min="1" max="4320">
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-1">Uma ocorrência é considerada atrasada quando excede o prazo desde o encaminhamento até à resolução.</p>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <button type="submit" class="btn-primary">Guardar configurações</button>
            </div>
        </form>
    </div>
</div>
@endsection