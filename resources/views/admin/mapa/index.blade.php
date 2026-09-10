@extends('layouts.admin')

@section('titulo', 'Mapa de Ocorrências')
@push('styles')
@vite(['resources/js/mapa.js'])
<style>
@keyframes konda-pulso {
    0% { transform: scale(0.6); opacity: 0.8; }
    100% { transform: scale(2.2); opacity: 0; }
}
.leaflet-popup-content-wrapper { border-radius: 12px; }
</style>
@endpush

@section('content')
<div class="card overflow-hidden" x-data="mapaController()">
    <div class="card-header flex flex-col sm:flex-row items-start sm:items-center gap-3 justify-between border-b border-slate-200">
        <div>
            <h2 class="font-semibold text-slate-800">Mapa de ocorrências — Luanda</h2>
            <p class="text-xs text-slate-400 mt-0.5">Toque numa ocorrência para aproximar e ver os detalhes. Toque 3 vezes para traçar a rota até ao local (linha azul, como no Google Maps).</p>
        </div>
        <div class="flex items-center gap-1.5 flex-wrap" x-data="{ base: 'satelite' }" @konda-base.window="base = $event.detail.base">
            <span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-700 text-xs font-semibold whitespace-nowrap">
                <span x-text="totalOcorrencias"></span> ocorrências
            </span>
            <template x-for="b in ['satelite','ruas','hibrido','topografico']" :key="b">
                <button type="button"
                        @click="KondaMapa.trocarBase(b)"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                        :class="base === b ? 'bg-konda-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        x-text="({satelite:'Satélite', ruas:'Ruas', hibrido:'Híbrido', topografico:'Terreno'})[b]"></button>
            </template>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4">
        {{-- Painel de filtros --}}
        <div class="lg:col-span-1 border-r border-slate-200 p-4 bg-slate-50 space-y-4 max-h-[600px] overflow-y-auto">
            <h3 class="text-sm font-semibold text-slate-700">Filtros</h3>
            <div>
                <label class="label">Categoria</label>
                <select x-model="filtros.categoria_id" class="select" @change="filtrar()">
                    <option value="">Todas</option>
                    @foreach($categorias as $c)
                        <option value="{{ $c->id }}">{{ $c->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Prioridade</label>
                <select x-model="filtros.prioridade" class="select" @change="filtrar()">
                    <option value="">Todas</option>
                    @foreach(App\Models\Ocorrencia::PRIORIDADES as $valor => $label)
                        <option value="{{ $valor }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Estado</label>
                <select x-model="filtros.status" class="select" @change="filtrar()">
                    <option value="">Todos</option>
                    @foreach(App\Models\Ocorrencia::STATUS as $valor => $label)
                        <option value="{{ $valor }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Bairro</label>
                <select x-model="filtros.bairro_id" class="select" @change="filtrar()">
                    <option value="">Todos</option>
                    @foreach($bairros as $b)
                        <option value="{{ $b->id }}">{{ $b->municipio?->nome }} — {{ $b->nome }}</option>
                    @endforeach
                </select>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-semibold text-slate-700 mb-3">Camadas</h3>
                <div class="space-y-2 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" x-model="mostrarOcorrencias" @change="filtrosAlterados()" class="rounded"> Ocorrências
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" x-model="mostrarHeatmap" @change="filtrosAlterados()" class="rounded"> Heatmap
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-semibold text-slate-700 mb-3">Legenda</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-red-500"></span> Crítica</div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-orange-500"></span> Alta</div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-yellow-500"></span> Média</div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-green-500"></span> Baixa</div>
                </div>
            </div>
        </div>

        {{-- Mapa --}}
        <div class="lg:col-span-3 relative">
            <div id="mapa-principal" class="w-full h-[calc(100vh-220px)] min-h-[520px] z-0"></div>

            {{-- Rastreio --}}
            <div class="absolute top-4 left-4 z-[1000] flex flex-col gap-2">
                <button @click="alternarRastreio()"
                        class="shadow-lg rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition-colors"
                        :class="rastreando ? 'bg-blue-600 text-white' : 'bg-white text-slate-700 hover:bg-blue-50 border border-slate-200'">
                    <template x-if="rastreando">
                        <span class="relative flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
                        </span>
                    </template>
                    <template x-if="!rastreando">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </template>
                    <span x-text="rastreando ? 'Rastreando a minha localização' : 'Rastrear a minha localização'"></span>
                </button>
                <button @click="limparRota()" x-show="rotaAtiva"
                        class="shadow-lg rounded-xl px-3 py-2 text-xs font-semibold bg-white text-red-600 hover:bg-red-50 border border-slate-200 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Limpar rota
                </button>
            </div>

            {{-- Painel da rota --}}
            <template x-if="rotaInfo">
            <div x-transition.opacity
                 class="absolute bottom-4 left-4 z-[1000] bg-white rounded-xl shadow-xl border border-slate-200 p-3 w-72">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-slate-800">Rota até à ocorrência</h3>
                    <button @click="limparRota()" class="text-slate-400 hover:text-red-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span>
                        <span class="text-slate-500">Partida</span>
                    </div>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span>
                        <span class="text-slate-500">Ocorrência</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-3">
                    <div class="rounded-lg bg-blue-50 p-2 text-center">
                        <p class="text-xs text-slate-500">Distância</p>
                        <p class="font-bold text-blue-700 text-sm" x-text="rotaInfo?.distanciaKm ? rotaInfo.distanciaKm + ' km' : '—'"></p>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-2 text-center">
                        <p class="text-xs text-slate-500">Duração (carro)</p>
                        <p class="font-bold text-emerald-700 text-sm" x-text="rotaInfo?.duracaoMin ? rotaInfo.duracaoMin + ' min' : '—'"></p>
                    </div>
                </div>
                <a :href="rotaInfo ? `https://www.google.com/maps/dir/?api=1&origin=${rotaInfo.origem[0]},${rotaInfo.origem[1]}&destination=${rotaInfo.destino[0]},${rotaInfo.destino[1]}&travelmode=driving` : '#'"
                   target="_blank" rel="noopener"
                   class="mt-3 w-full inline-flex items-center justify-center gap-1.5 rounded-lg bg-konda-600 hover:bg-konda-700 text-white text-xs font-semibold px-3 py-2 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    Abrir no Google Maps
                </a>
            </div>
            </template>

            {{-- Aviso --}}
            <div x-show="aviso" x-transition.opacity
                 class="absolute bottom-4 right-4 z-[1000] bg-amber-50 border border-amber-200 text-amber-800 rounded-xl shadow-lg px-4 py-3 text-sm max-w-xs">
                <p x-text="aviso"></p>
            </div>

            <button @click="centralizarLuanda()" class="absolute bottom-4 right-16 btn-secondary shadow-lg z-[1000] flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Centralizar
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function mapaController() {
    return {
        mapaInicializado: false,
        mostrarOcorrencias: true,
        mostrarHeatmap: false,
        totalOcorrencias: 0,
        rastreando: false,
        rotaAtiva: false,
        rotaInfo: null,
        aviso: '',
        avisoTimer: null,
        timer: null,
        filtros: {
            categoria_id: '',
            prioridade: '',
            status: '',
            bairro_id: '',
        },
        async init() {
            await this.carregarDados();

            window.addEventListener('konda-rastreio', (e) => {
                this.rastreando = e.detail.ativo;
            });
            window.addEventListener('konda-rota', (e) => {
                this.rotaAtiva = e.detail.ativa;
                this.rotaInfo = e.detail.ativa ? e.detail : null;
            });
            window.addEventListener('konda-aviso', (e) => {
                this.mostrarAviso(e.detail.texto);
            });

            this.timer = setInterval(() => this.atualizarAnuncios(), 60000);
        },
        destroy() {
            if (this.timer) clearInterval(this.timer);
            if (this.avisoTimer) clearTimeout(this.avisoTimer);
        },
        mostrarAviso(texto) {
            this.aviso = texto;
            if (this.avisoTimer) clearTimeout(this.avisoTimer);
            this.avisoTimer = setTimeout(() => { this.aviso = ''; }, 6000);
        },
        alternarRastreio() {
            if (!this.mapaInicializado) return;
            if (this.rastreando) {
                KondaMapa.pararRastreamento();
            } else {
                KondaMapa.iniciarRastreamento();
            }
        },
        limparRota() {
            if (!this.mapaInicializado) return;
            KondaMapa.limparRota();
        },
        async carregarDados() {
            let url = '{{ route('admin.mapa.dados') }}?';
            if (this.filtros.categoria_id) url += `&categoria_id=${this.filtros.categoria_id}`;
            if (this.filtros.prioridade) url += `&prioridade=${this.filtros.prioridade}`;
            if (this.filtros.status) url += `&status=${this.filtros.status}`;
            if (this.filtros.bairro_id) url += `&bairro_id=${this.filtros.bairro_id}`;

            const resp = await fetch(url);
            const dados = await resp.json();

            this.totalOcorrencias = (dados.ocorrencias || []).length;

            if (!this.mapaInicializado) {
                KondaMapa.init(document.getElementById('mapa-principal'), dados.ocorrencias, {
                    base: 'satelite',
                    zoom: 11,
                    mostrarHeatmap: false,
                    centralizar: true,
                });
                this.mapaInicializado = true;

                KondaMapa.iniciarRastreamento();
            } else {
                KondaMapa.aplicarFiltros(this.filtros);
            }
        },
        async atualizarAnuncios() {
            if (!this.mapaInicializado) return;
            let url = '{{ route('admin.mapa.dados') }}?';
            if (this.filtros.categoria_id) url += `&categoria_id=${this.filtros.categoria_id}`;
            if (this.filtros.prioridade) url += `&prioridade=${this.filtros.prioridade}`;
            if (this.filtros.status) url += `&status=${this.filtros.status}`;
            if (this.filtros.bairro_id) url += `&bairro_id=${this.filtros.bairro_id}`;

            const resp = await fetch(url);
            const dados = await resp.json();
            this.totalOcorrencias = (dados.ocorrencias || []).length;
            KondaMapa.recarregar(dados.ocorrencias, {
                mostrarHeatmap: this.mostrarHeatmap,
                centralizar: false,
            });
        },
        filtrar() {
            KondaMapa.aplicarFiltros(this.filtros);
        },
        filtrosAlterados() {
            if (this.mapaInicializado) {
                if (this.mostrarOcorrencias) {
                    if (!KondaMapa.map.hasLayer(KondaMapa.markerCluster)) KondaMapa.map.addLayer(KondaMapa.markerCluster);
                } else {
                    KondaMapa.map.removeLayer(KondaMapa.markerCluster);
                }
                if (this.mostrarHeatmap) {
                    KondaMapa.ativarHeatmap();
                } else {
                    KondaMapa.desativarHeatmap();
                }
            }
        },
        centralizarLuanda() {
            KondaMapa.map.setView([-8.8383, 13.2344], 11);
        },
    }
}
</script>
@endpush
@endsection