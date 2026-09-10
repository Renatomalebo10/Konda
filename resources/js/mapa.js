import L from 'leaflet';
import 'leaflet.markercluster';
import 'leaflet.heat';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';

const BASES = {
    ruas: {
        label: 'Ruas',
        url: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 19,
    },
    satelite: {
        label: 'Satélite',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri &#8212; Maxar, Earthstar Geographics',
        maxZoom: 19,
        overlays: [{
            url: 'https://{s}.basemaps.cartocdn.com/light_only_labels/{z}/{x}/{y}{r}.png',
            attribution: '&copy; OpenStreetMap &copy; CARTO',
        }],
    },
    hibrido: {
        label: 'Híbrido',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19,
    },
    topografico: {
        label: 'Terreno',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19,
    },
};

const UID = () => 'konda-' + Math.random().toString(36).slice(2, 9);

window.KondaMapa = {
    map: null,
    markerCluster: null,
    marcadores: [],
    heatLayer: null,
    baseAtual: null,
    baseLayer: null,
    overlayLayers: [],

    watchId: null,
    rastreamentoAtivo: false,
    seguirPosicao: false,
    posicaoUsuario: null,
    marcadorUsuario: null,
    circuloPrecisao: null,

    rotaAtiva: false,
    rotaLayer: null,

    init(el, dados, opcoes = {}) {
        this.map = L.map(el, {
            center: opcoes.center || [-8.8383, 13.2344],
            zoom: opcoes.zoom || 12,
            maxZoom: 19,
            scrollWheelZoom: true,
            preferCanvas: true,
            zoomControl: true,
        });

        this.marcadores = [];
        this.markerCluster = L.markerClusterGroup({
            maxClusterRadius: 50,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
        });
        this.rotaLayer = L.layerGroup();
        this.map.addLayer(this.markerCluster);
        this.map.addLayer(this.rotaLayer);

        this.trocarBase(opcoes.base || 'satelite');

        this.adicionarOcorrencias(dados, opcoes);

        if (opcoes.mostrarHeatmap) {
            this.ativarHeatmap();
        }

        if (opcoes.centralizar !== false && this.marcadores.length) {
            this.encaixarOcorrencias();
        } else {
            this.map.setView(opcoes.center || [-8.8383, 13.2344], opcoes.zoom || 11);
        }

        requestAnimationFrame(() => {
            if (this.map) this.map.invalidateSize();
        });

        this.map.on('dragstart', () => {
            this.seguirPosicao = false;
        });

        return this.map;
    },

    trocarBase(nome = null) {
        if (!this.map) return;

        const base = nome && BASES[nome] ? nome : 'satelite';
        if (this.baseAtual === base) return;

        if (this.baseLayer) this.map.removeLayer(this.baseLayer);
        this.overlayLayers.forEach((l) => this.map.removeLayer(l));
        this.overlayLayers = [];

        const cfg = BASES[base];
        this.baseLayer = L.tileLayer(cfg.url, {
            attribution: cfg.attribution,
            maxZoom: cfg.maxZoom || 19,
        });
        this.baseLayer.addTo(this.map);

        (cfg.overlays || []).forEach((ov) => {
            const l = L.tileLayer(ov.url, {
                attribution: ov.attribution,
                maxZoom: cfg.maxZoom || 19,
            });
            l.addTo(this.map);
            this.overlayLayers.push(l);
        });

        this.baseAtual = base;
        window.dispatchEvent(new CustomEvent('konda-base', { detail: { base } }));
    },

    criarPopup(o) {
        const prioridadeLabel = (o.prioridade || '').charAt(0).toUpperCase() + (o.prioridade || '').slice(1);
        const statusMap = {
            pendente: 'Pendente', em_analise: 'Em análise', validada: 'Validada',
            encaminhada: 'Encaminhada', em_atendimento: 'Em atendimento',
            resolvida: 'Resolvida', rejeitada: 'Rejeitada', cancelada: 'Cancelada'
        };
        const bairro = o.bairro?.nome || o.bairro_id || '—';
        const local = o.bairro?.municipio?.nome ? `${o.bairro.nome} — ${o.bairro.municipio.nome}` : bairro;

        const linkGoogle = o.latitude != null && o.longitude != null
            ? `https://www.google.com/maps?q=${o.latitude},${o.longitude}&z=16&hl=pt`
            : null;
        const linkStreet = o.latitude != null && o.longitude != null
            ? `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${o.latitude},${o.longitude}`
            : null;

        return `
            <div class="text-sm" style="min-width: 250px;">
                <div class="font-bold mb-1">${o.protocolo} <span class="text-xs text-slate-500">(${statusMap[o.status] || o.status})</span></div>
                <div class="mb-1"><span class="font-semibold">Categoria:</span> ${o.categoria?.nome || '—'}</div>
                <div class="mb-1"><span class="font-semibold">Local:</span> ${local}</div>
                <div class="mb-1"><span class="font-semibold">Prioridade:</span> ${prioridadeLabel}</div>
                <div class="text-slate-500 mb-1 line-clamp-2">${o.descricao || ''}</div>
                <div class="text-xs text-slate-400 mb-2">${new Date(o.created_at).toLocaleString('pt-PT')}</div>
                <div class="flex flex-wrap gap-2">
                    <a href="/admin/ocorrencias/${o.id}" class="inline-block text-konda-600 font-semibold hover:underline">Ver ocorrência</a>
                    <button type="button" onclick="KondaMapa.traçarRota(${o.latitude}, ${o.longitude})" class="inline-flex items-center gap-1 text-blue-600 font-semibold hover:underline">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        Traçar rota
                    </button>
                </div>
                <div class="flex flex-wrap gap-2 mt-1">
                    ${linkStreet ? `<a href="${linkStreet}" target="_blank" rel="noopener" class="inline-block text-emerald-600 text-xs font-semibold hover:underline">Vista de rua (3D)</a>` : ''}
                    ${linkGoogle ? `<a href="${linkGoogle}" target="_blank" rel="noopener" class="inline-block text-red-500 text-xs font-semibold hover:underline">Google Maps</a>` : ''}
                </div>
            </div>
        `;
    },

    adicionarOcorrencias(dados, opcoes = {}) {
        if (!this.markerCluster || !dados || !dados.length) return;

        const prioridadeCores = {
            critica: '#dc2626',
            alta: '#f97316',
            media: '#eab308',
            baixa: '#16a34a',
        };

        dados.forEach((o) => {
            if (o.latitude == null || o.longitude == null) return;

            const cor = prioridadeCores[o.prioridade] || '#16a34a';
            const icone = L.divIcon({
                className: '',
                html: `<div style="background:${cor};width:22px;height:22px;border-radius:50%;border:2.5px solid white;box-shadow:0 2px 6px rgba(0,0,0,.4);"></div>`,
                iconSize: [22, 22],
                iconAnchor: [11, 11],
            });

            const marcador = L.marker([o.latitude, o.longitude], { icon: icone })
                .bindPopup(this.criarPopup(o));

            marcador._toques = 0;
            marcador._ultimoToque = 0;

            marcador.on('click', () => this.aoTocar(marcador, o));

            this.marcadores.push({ id: o.id, marcador, dados: o });
            this.markerCluster.addLayer(marcador);
        });
    },

    aoTocar(marcador, o) {
        if (!this.map) return;

        const agora = Date.now();
        const limite = 800;

        if (agora - marcador._ultimoToque > limite) {
            marcador._toques = 0;
        }
        marcador._ultimoToque = agora;
        marcador._toques += 1;

        this.map.setView(marcador.getLatLng(), Math.max(this.map.getZoom(), 16));
        marcador.openPopup();

        if (marcador._toques >= 3) {
            marcador._toques = 0;
            this.traçarRota(o.latitude, o.longitude);
        }
    },

    async traçarRota(lat, lng) {
        if (!this.map) return;

        const origem = this.posicaoUsuario || await this.obterPosicao();
        if (!origem) {
            window.dispatchEvent(new CustomEvent('konda-aviso', {
                detail: { texto: 'Por favor, permita o acesso à localização para traçar a rota.' },
            }));
            return;
        }

        const [latOrigem, lngOrigem] = origem;

        this.limparRota(true);
        this.rotaAtiva = true;

        const marcadorOrigem = L.marker([latOrigem, lngOrigem], {
            icon: L.divIcon({
                className: '',
                html: '<div style="background:#2563eb;width:20px;height:20px;border-radius:50%;border:3px solid white;box-shadow:0 2px 6px rgba(37,99,235,.6);"></div>',
                iconSize: [20, 20],
                iconAnchor: [10, 10],
            }),
        }).addTo(this.rotaLayer);

        const marcadorDestino = L.marker([lat, lng], {
            icon: L.divIcon({
                className: '',
                html: '<div style="background:#dc2626;width:20px;height:20px;border-radius:50%;border:3px solid white;box-shadow:0 2px 6px rgba(220,38,38,.6);"></div>',
                iconSize: [20, 20],
                iconAnchor: [10, 10],
            }),
        }).addTo(this.rotaLayer);

        this.rotaLayer.marcadorOrigem = marcadorOrigem;
        this.rotaLayer.marcadorDestino = marcadorDestino;

        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${lngOrigem},${latOrigem};${lng},${lat}?overview=full&geometries=geojson`;
            const resp = await fetch(url);
            const dados = await resp.json();

            let distanciaKm = null;
            let duracaoMin = null;

            if (dados.code === 'Ok' && dados.routes.length) {
                const rota = dados.routes[0];
                const coords = rota.geometry.coordinates.map((c) => [c[1], c[0]]);

                L.polyline(coords, {
                    color: '#2563eb',
                    weight: 6,
                    opacity: 0.9,
                    lineCap: 'round',
                    lineJoin: 'round',
                }).addTo(this.rotaLayer);

                L.polyline(coords, {
                    color: 'white',
                    weight: 2,
                    opacity: 0.9,
                    dashArray: '1 8',
                    lineCap: 'round',
                }).addTo(this.rotaLayer);

                distanciaKm = (rota.distance / 1000).toFixed(1);
                duracaoMin = Math.round(rota.duration / 60);

                this.map.fitBounds(L.latLngBounds(coords).pad(0.1), { padding: [40, 40], maxZoom: 16 });
            } else {
                const linha = L.polyline([[latOrigem, lngOrigem], [lat, lng]], {
                    color: '#2563eb', weight: 3, opacity: 0.7, dashArray: '6 8',
                }).addTo(this.rotaLayer);
                distanciaKm = String((this.map.distance([latOrigem, lngOrigem], [lat, lng]) / 1000).toFixed(1));
                duracaoMin = Math.round(parseFloat(distanciaKm) * 15);
                this.map.fitBounds(linha.getBounds().pad(0.2), { padding: [40, 40], maxZoom: 14 });
            }

            window.dispatchEvent(new CustomEvent('konda-rota', {
                detail: { ativa: true, distanciaKm, duracaoMin, origem: [latOrigem, lngOrigem], destino: [lat, lng] },
            }));
        } catch (e) {
            window.dispatchEvent(new CustomEvent('konda-aviso', {
                detail: { texto: 'Não foi possível calcular a rota neste momento. Verifique a ligação à internet.' },
            }));
        }
    },

    limparRota(apenasLinhas = false) {
        if (this.rotaLayer) {
            this.rotaLayer.clearLayers();
        }
        this.rotaAtiva = false;
        if (!apenasLinhas) {
            window.dispatchEvent(new CustomEvent('konda-rota', { detail: { ativa: false } }));
        }
    },

    obterPosicao() {
        return new Promise((resolve) => {
            if (!navigator.geolocation) return resolve(null);
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const p = [pos.coords.latitude, pos.coords.longitude];
                    this.posicaoUsuario = p;
                    this.onPosicao(pos);
                    resolve(p);
                },
                () => resolve(null),
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
            );
        });
    },

    iniciarRastreamento() {
        if (!this.map || !navigator.geolocation) return;
        if (this.rastreamentoAtivo) return;

        this.rastreamentoAtivo = true;
        this.seguirPosicao = true;

        this.watchId = navigator.geolocation.watchPosition(
            (pos) => {
                this.posicaoUsuario = [pos.coords.latitude, pos.coords.longitude];
                this.onPosicao(pos);
            },
            (err) => {
                console.warn('Erro geolocalização:', err);
                window.dispatchEvent(new CustomEvent('konda-aviso', {
                    detail: { texto: 'Não foi possível obter a localização. Verifique as permissões do navegador.' },
                }));
            },
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 5000 }
        );

        window.dispatchEvent(new CustomEvent('konda-rastreio', { detail: { ativo: true } }));
    },

    pararRastreamento() {
        if (this.watchId != null) {
            navigator.geolocation.clearWatch(this.watchId);
            this.watchId = null;
        }
        this.rastreamentoAtivo = false;
        this.seguirPosicao = false;

        if (this.marcadorUsuario) {
            this.map.removeLayer(this.marcadorUsuario);
            this.marcadorUsuario = null;
        }
        if (this.circuloPrecisao) {
            this.map.removeLayer(this.circuloPrecisao);
            this.circuloPrecisao = null;
        }

        window.dispatchEvent(new CustomEvent('konda-rastreio', { detail: { ativo: false } }));
    },

    alternarRastreamento() {
        if (this.rastreamentoAtivo) {
            this.pararRastreamento();
        } else {
            this.iniciarRastreamento();
        }
    },

    onPosicao(pos) {
        if (!this.map) return;

        const { latitude, longitude, accuracy } = pos.coords;

        if (!this.marcadorUsuario) {
            this.marcadorUsuario = L.marker([latitude, longitude], {
                icon: L.divIcon({
                    className: '',
                    html: '<div style="position:relative;width:24px;height:24px;"><div style="position:absolute;inset:-6px;border-radius:50%;background:rgba(37,99,235,.25);animation:konda-pulso 1.6s ease-out infinite;"></div><div style="position:absolute;inset:4px;border-radius:50%;background:#2563eb;border:2.5px solid white;box-shadow:0 2px 6px rgba(37,99,235,.7);"></div></div>',
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                }),
                zIndexOffset: 1000,
            }).addTo(this.map);

            this.circuloPrecisao = L.circle([latitude, longitude], {
                radius: accuracy || 50,
                color: '#2563eb',
                weight: 1,
                fillColor: '#2563eb',
                fillOpacity: 0.08,
            }).addTo(this.map);
        } else {
            this.marcadorUsuario.setLatLng([latitude, longitude]);
            this.circuloPrecisao.setLatLng([latitude, longitude]);
            this.circuloPrecisao.setRadius(accuracy || 50);
        }

        if (this.seguirPosicao && !this.rotaAtiva) {
            this.map.setView([latitude, longitude], Math.max(this.map.getZoom(), 16), { animate: true });
        }
    },

    encaixarOcorrencias() {
        if (!this.map || !this.marcadores.length) return;
        const bounds = L.latLngBounds(this.marcadores.map(m => m.marcador.getLatLng()));
        this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
    },

    ativarHeatmap() {
        const pontos = this.marcadores
            .map(m => m.dados)
            .filter(o => o.latitude != null && o.longitude != null)
            .map(o => [o.latitude, o.longitude, 1]);
        if (!pontos.length) return;
        if (!this.heatLayer) {
            this.heatLayer = L.heatLayer(pontos, { radius: 28, blur: 22, maxZoom: 16 });
        } else {
            this.heatLayer.setLatLngs(pontos);
        }
        this.map.addLayer(this.heatLayer);
    },

    desativarHeatmap() {
        if (this.heatLayer) this.map.removeLayer(this.heatLayer);
    },

    centralizar(id) {
        const item = this.marcadores.find(m => m.id === parseInt(id, 10));
        if (item) {
            this.map.setView(item.marcador.getLatLng(), Math.max(this.map.getZoom(), 16));
            item.marcador.openPopup();
        } else {
            this.encaixarOcorrencias();
        }
    },

    centralizarCoordenadas(lat, lng, zoom = 11) {
        if (this.map) this.map.setView([lat, lng], zoom);
    },

    zoomIn() {
        if (this.map) this.map.setZoom(this.map.getZoom() + 1);
    },

    zoomOut() {
        if (this.map) this.map.setZoom(this.map.getZoom() - 1);
    },

    recarregar(dados, opcoes = {}) {
        if (!this.map || !this.markerCluster) return;
        this.markerCluster.clearLayers();
        this.marcadores = [];

        this.adicionarOcorrencias(dados, opcoes);

        if (opcoes.mostrarHeatmap) {
            this.ativarHeatmap();
        } else {
            this.desativarHeatmap();
        }

        if (opcoes.centralizar && dados && dados.length) {
            this.encaixarOcorrencias();
        }
    },

    aplicarFiltros(opcoes = {}) {
        this.marcadores.forEach(({ marcador, dados }) => {
            const mostrarOcorrencia = (o) => {
                if (opcoes.categoria_id && o.categoria_id != opcoes.categoria_id) return false;
                if (opcoes.prioridade && o.prioridade != opcoes.prioridade) return false;
                if (opcoes.status && o.status != opcoes.status) return false;
                if (opcoes.bairro_id && o.bairro_id != opcoes.bairro_id) return false;
                return true;
            };

            if (mostrarOcorrencia(dados)) {
                if (!this.markerCluster.hasLayer(marcador)) this.markerCluster.addLayer(marcador);
            } else {
                this.markerCluster.removeLayer(marcador);
            }
        });
    },
};