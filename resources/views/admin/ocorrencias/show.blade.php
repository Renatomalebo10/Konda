@extends('layouts.admin')

@section('titulo', 'Ocorrência ' . $ocorrencia->protocolo)

@push('styles')
@vite(['resources/js/mapa.js'])
@endpush

@section('content')
<div class="mb-4 flex flex-wrap items-center gap-3 justify-between">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.ocorrencias.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
        <h1 class="text-xl font-bold text-slate-800 font-mono">{{ $ocorrencia->protocolo }}</h1>
        @php $estados = ['pendente' => 'badge-amber', 'em_analise' => 'badge-blue', 'validada' => 'badge-blue', 'encaminhada' => 'badge-purple', 'em_atendimento' => 'badge-blue', 'resolvida' => 'badge-green', 'rejeitada' => 'badge-red', 'cancelada' => 'badge-slate']; @endphp
        <span class="{{ $estados[$ocorrencia->status] ?? 'badge-slate' }}">{{ $ocorrencia->status_label }}</span>
    </div>
    <div class="flex gap-2">
        @can('validar', $ocorrencia)
            @unless(in_array($ocorrencia->status, ['validada', 'resolvida', 'rejeitada']))
                <button type="button" onclick="document.getElementById('form-validar').submit()" class="btn-success">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Validar
                </button>
                <form id="form-validar" method="POST" action="{{ route('admin.ocorrencias.validar', $ocorrencia) }}" class="hidden">
                    @csrf @method('PATCH')
                    <input type="hidden" name="observacao" value="Ocorrência validada pelo operador.">
                </form>
            @endunless
        @endcan
        @can('encaminhar', $ocorrencia)
            <a href="{{ route('admin.ocorrencias.encaminhar', $ocorrencia) }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg> Encaminhar
            </a>
        @endcan
        @can('aceitar', $ocorrencia)
            <button type="button" onclick="document.getElementById('form-aceitar').submit()" class="btn-success">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Aceitar atendimento
            </button>
            <form id="form-aceitar" method="POST" action="{{ route('admin.ocorrencias.aceitar', $ocorrencia) }}" class="hidden">
                @csrf
            </form>
        @endcan
        @can('resolver', $ocorrencia)
            @unless($ocorrencia->status === 'resolvida')
                <button type="button" onclick="document.getElementById('form-resolver').showModal()" class="btn-success">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Resolver
                </button>
            @endunless
        @endcan
        @can('gerir-ocorrencias')
            <a href="{{ route('admin.ocorrencias.edit', $ocorrencia) }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg> Editar
            </a>
        @endcan
        @can('visualizar-relatorios')
            <a href="{{ route('admin.ocorrencias.relatorio', $ocorrencia) }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Relatório PDF
            </a>
        @endcan
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    {{-- Coluna principal --}}
    <div class="xl:col-span-2 space-y-6">
        {{-- Informações --}}
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Informações da ocorrência</h2></div>
            <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="label">Categoria</p>
                    <p class="text-sm"><x-categoria-badge :categoria="$ocorrencia->categoria" /></p>
                </div>
                <div>
                    <p class="label">Prioridade</p>
                    @php $cores = ['critica' => 'badge-red', 'alta' => 'badge-orange', 'media' => 'badge-amber', 'baixa' => 'badge-green']; @endphp
                    <span class="{{ $cores[$ocorrencia->prioridade] ?? 'badge-slate' }}">{{ $ocorrencia->prioridade_label }}</span>
                </div>
                <div>
                    <p class="label">Confiança</p>
                    <p class="text-sm">{{ $ocorrencia->confianca }}</p>
                </div>
                <div>
                    <p class="label">Registada em</p>
                    <p class="text-sm">{{ $ocorrencia->created_at->format('d/m/Y H:i') }}</p>
                </div>
                <div>
                    <p class="label">Entidade responsável</p>
                    <p class="text-sm">{{ $ocorrencia->entidadeAtual?->nome ?? '—' }}</p>
                </div>
                <div class="md:col-span-2">
                    <p class="label">Descrição</p>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $ocorrencia->descricao }}</p>
                </div>
            </div>
        </div>

        {{-- Localização --}}
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Localização</h2></div>
            <div class="card-body">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                    <div>
                        <p class="label">Endereço</p>
                        <p class="text-sm">{{ $ocorrencia->endereco ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="label">Bairro</p>
                        <p class="text-sm">{{ $ocorrencia->bairro?->nome ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="label">Município</p>
                        <p class="text-sm">{{ $ocorrencia->bairro?->municipio?->nome ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="label">Província</p>
                        <p class="text-sm">{{ $ocorrencia->bairro?->municipio?->provincia?->nome ?? '—' }}</p>
                    </div>
                </div>
                @if($ocorrencia->latitude && $ocorrencia->longitude)
                    <div id="ocorrencia-mapa" class="w-full h-72 rounded-lg z-0"
                         data-lat="{{ $ocorrencia->latitude }}" data-lng="{{ $ocorrencia->longitude }}"></div>
                    <div class="mt-2 text-xs text-slate-500">
                        Lat: {{ $ocorrencia->latitude }} | Lng: {{ $ocorrencia->longitude }}
                    </div>
                @else
                    <div class="bg-slate-50 rounded-lg p-8 text-center text-slate-400 text-sm">Sem coordenadas registadas.</div>
                @endif
            </div>
        </div>

        {{-- Evidências --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Evidências ({{ $ocorrencia->anexos->count() }})</h2>
            </div>
            <div class="card-body">
                @if($ocorrencia->anexos->count())
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-4">
                        @foreach($ocorrencia->anexos as $anexo)
                            @if(in_array($anexo->tipo, ['image/jpeg', 'image/png', 'image/webp']))
                                <a href="{{ asset('storage/' . $anexo->caminho) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $anexo->caminho) }}" class="w-full h-32 object-cover rounded-lg border border-slate-200" alt="{{ $anexo->nome_original }}">
                                </a>
                            @else
                                <a href="{{ asset('storage/' . $anexo->caminho) }}" target="_blank" class="p-4 rounded-lg border border-slate-200 flex items-center gap-2 text-sm hover:bg-slate-50">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> {{ $anexo->nome_original }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-400">Nenhuma imagem ou anexo.</p>
                @endif

                <form method="POST" action="{{ route('admin.ocorrencias.anexos', $ocorrencia) }}" enctype="multipart/form-data" class="border-t border-slate-200 pt-4">
                    @csrf
                    <div class="flex gap-3 items-end">
                        <div class="flex-1">
                            <label class="label">Anexar imagem/vídeo</label>
                            <input type="file" name="anexo" accept=".jpg,.jpeg,.png,.webp,.pdf,.mp4" class="input">
                        </div>
                        <button type="submit" class="btn-secondary">Enviar</button>
                    </div>
                    @error('anexo')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </form>
            </div>
        </div>

        {{-- Histórico --}}
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Histórico</h2></div>
            <div class="card-body">
                <div class="space-y-0 relative pl-6 before:content-[''] before:absolute before:left-2 before:top-1 before:bottom-1 before:w-0.5 before:bg-slate-200">
                    @foreach($ocorrencia->historico as $h)
                        <div class="relative pb-5">
                            <div class="absolute -left-[22px] top-1 w-3 h-3 rounded-full border-2 border-slate-200 bg-white"></div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-slate-400">{{ $h->created_at->format('d/m/Y H:i') }}</span>
                                @if($h->usuario)
                                    <span class="text-xs text-slate-500">· {{ $h->usuario->name }}</span>
                                @endif
                            </div>
                            <div class="text-sm mt-1">
                                @if($h->estado_anterior)
                                    <span class="font-medium text-slate-400">{{ $h->estado_anterior_label }}</span>
                                    <span class="text-slate-400">→</span>
                                @endif
                                <span class="font-semibold text-slate-700">{{ $h->estado_novo_label }}</span>
                            </div>
                            @if($h->observacao)
                                <p class="text-sm text-slate-500 mt-0.5">"{{ $h->observacao }}"</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Coluna lateral --}}
    <div class="space-y-6">
        {{-- Ações de estado --}}
        @can('atualizarEstado', $ocorrencia)
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Alterar estado</h2></div>
            <div class="card-body">
                @if($statusTransicoes)
                    <form method="POST" action="{{ route('admin.ocorrencias.estado', $ocorrencia) }}" class="space-y-3" x-data="{ estado: '' }">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label">Novo estado</label>
                            <select name="estado" x-model="estado" class="select" required>
                                <option value="">Selecione...</option>
                                @foreach($statusTransicoes as $t)
                                    <option value="{{ $t['valor'] }}">{{ $t['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Observação</label>
                            <textarea name="observacao" class="textarea" placeholder="Observação sobre a mudança de estado"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full">Alterar estado</button>
                    </form>
                @else
                    <p class="text-sm text-slate-400">Não há mais transições para este estado.</p>
                @endif
            </div>
        </div>
        @endcan

        {{-- Alterar prioridade --}}
        @can('alterarPrioridade', $ocorrencia)
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Alterar prioridade</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.ocorrencias.prioridade', $ocorrencia) }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <div>
                        <label class="label">Prioridade</label>
                        <select name="prioridade" class="select">
                            @foreach(App\Models\Ocorrencia::PRIORIDADES as $valor => $label)
                                <option value="{{ $valor }}" {{ $ocorrencia->prioridade == $valor ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-warning w-full">Atualizar prioridade</button>
                </form>
            </div>
        </div>
        @endcan

        {{-- Resolver --}}
        @can('resolver', $ocorrencia)
        <dialog id="form-resolver" class="rounded-xl p-0 w-full max-w-lg backdrop:bg-black/50">
            <form method="POST" action="{{ route('admin.ocorrencias.resolver', $ocorrencia) }}" class="card">
                @csrf
                <div class="card-header flex items-center justify-between">
                    <h2 class="font-semibold text-slate-800">Resolver ocorrência {{ $ocorrencia->protocolo }}</h2>
                    <button type="button" onclick="document.getElementById('form-resolver').close()" class="text-slate-400 hover:text-slate-600">×</button>
                </div>
                <div class="card-body space-y-4">
                    <p class="text-sm text-slate-500">Descreva a resolução da ocorrência. Esta ação marca o atendimento como concluído.</p>
                    <div>
                        <label class="label">Descrição da resolução *</label>
                        <textarea name="descricao_resolucao" class="textarea" rows="4" placeholder="Ex.: Equipa deslocou-se ao local e removeu o lixo acumulado." required></textarea>
                        @error('descricao_resolucao')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" onclick="document.getElementById('form-resolver').close()" class="btn-secondary">Cancelar</button>
                        <button type="submit" class="btn-success">Marcar como resolvida</button>
                    </div>
                </div>
            </form>
        </dialog>
        @endcan

        {{-- Atualização do atendimento --}}
        @can('atender', $ocorrencia)
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Registar atualização</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.ocorrencias.atualizacoes', $ocorrencia) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Observação *</label>
                        <textarea name="descricao" class="textarea" rows="3" placeholder="Descreva o que foi feito / situação atual do atendimento..." required></textarea>
                        @error('descricao')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-primary w-full">Adicionar ao histórico</button>
                </form>
            </div>
        </div>
        @endcan

        {{-- Encaminhamentos --}}
        <div class="card">
            <div class="card-header"><h2 class="font-semibold text-slate-800">Encaminhamentos</h2></div>
            <div class="card-body">
                @forelse($ocorrencia->atribuicoes as $atrib)
                    <div class="mb-4 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-semibold text-sm text-slate-700">{{ $atrib->entidade?->nome }}</div>
                            <span class="badge {{ $atrib->status_atribuicao === 'encaminhada' ? 'badge-purple' : ($atrib->status_atribuicao === 'em_atendimento' ? 'badge-blue' : 'badge-green') }}">{{ $atrib->status_atribuicao_label }}</span>
                        </div>
                        @if($atrib->servico)
                            <div class="text-sm text-slate-500">Serviço: {{ $atrib->servico->nome }}</div>
                        @endif
                        @if($atrib->operador)
                            <div class="text-sm text-slate-500">Operador: {{ $atrib->operador->name }}</div>
                        @endif
                        <div class="text-xs text-slate-400 mt-1">
                            @if($atrib->aceito_em)
                                <span>Aceite em {{ $atrib->aceito_em->format('d/m/Y H:i') }}</span>
                            @endif
                        </div>
                        @if($atrib->observacao)
                            <p class="text-sm text-slate-600 mt-2">{{ $atrib->observacao }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Nenhum encaminhamento realizado.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapaEl = document.getElementById('ocorrencia-mapa');
    if (mapaEl && KondaMapa) {
        const lat = parseFloat(mapaEl.dataset.lat);
        const lng = parseFloat(mapaEl.dataset.lng);
        KondaMapa.init(mapaEl, [{
            id: {{ $ocorrencia->id }},
            latitude: lat,
            longitude: lng,
            protocolo: '{{ $ocorrencia->protocolo }}',
            categoria: { nome: '{{ $ocorrencia->categoria?->nome ?? "—" }}' },
            bairro: { nome: '{{ $ocorrencia->bairro?->nome ?? "—" }}' },
            prioridade: '{{ $ocorrencia->prioridade }}',
            status: '{{ $ocorrencia->status }}',
            descricao: '',
            created_at: '{{ $ocorrencia->created_at }}',
        }], {
            center: [lat, lng],
            zoom: 15,
            mostrarHeatmap: false,
        });
    }
});
</script>
@endpush
@endsection
