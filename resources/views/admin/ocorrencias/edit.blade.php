@extends('layouts.admin')

@section('titulo', 'Editar Ocorrência')
@section('styles')
@vite(['resources/js/mapa.js'])
@endsection

@section('content')
<div class="card max-w-3xl">
    <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Editar ocorrência — <span class="font-mono text-sm">{{ $ocorrencia->protocolo }}</span></h2>
        <a href="{{ route('admin.ocorrencias.show', $ocorrencia) }}" class="text-sm text-slate-500 hover:text-slate-700">← Voltar</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.ocorrencias.update', $ocorrencia) }}" class="space-y-4">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Categoria *</label>
                    <select name="categoria_id" class="select" required>
                        @foreach($categorias as $cat)
                            <option value="{{ $cat->id }}" {{ $ocorrencia->categoria_id == $cat->id ? 'selected' : '' }}>{{ $cat->nome }}</option>
                        @endforeach
                    </select>
                    @error('categoria_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Bairro</label>
                    <select name="bairro_id" class="select">
                        <option value="">Selecione o bairro</option>
                        @foreach($bairros as $b)
                            <option value="{{ $b->id }}" {{ $ocorrencia->bairro_id == $b->id ? 'selected' : '' }}>{{ $b->municipio?->nome }} — {{ $b->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Endereço</label>
                    <input type="text" name="endereco" value="{{ old('endereco', $ocorrencia->endereco) }}" class="input">
                </div>
            </div>

            <div>
                <label class="label">Descrição *</label>
                <textarea name="descricao" class="textarea" required>{{ old('descricao', $ocorrencia->descricao) }}</textarea>
                @error('descricao')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div x-data="{ lat: '{{ old('latitude', $ocorrencia->latitude ?? '-8.8383') }}', lng: '{{ old('longitude', $ocorrencia->longitude ?? '13.2344') }}' }">
                <label class="label">Localização (clique no mapa para atualizar)</label>
                <div id="form-mapa" class="w-full h-72 rounded-lg z-0"
                     data-lat="{{ $ocorrencia->latitude }}" data-lng="{{ $ocorrencia->longitude }}"></div>
                <div class="grid grid-cols-2 gap-4 mt-3">
                    <div>
                        <label class="label">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" x-model="lat" value="{{ $ocorrencia->latitude }}" class="input">
                    </div>
                    <div>
                        <label class="label">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" x-model="lng" value="{{ $ocorrencia->longitude }}" class="input">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                <a href="{{ route('admin.ocorrencias.show', $ocorrencia) }}" class="btn-secondary">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar alterações</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapaEl = document.getElementById('form-mapa');
    const latInicial = parseFloat(mapaEl.dataset.lat) || -8.8383;
    const lngInicial = parseFloat(mapaEl.dataset.lng) || 13.2344;

    const mapa = KondaMapa.init(mapaEl, [], {
        center: [latInicial, lngInicial],
        zoom: 14,
        mostrarHeatmap: false,
    });

    let marcador = L.marker([latInicial, lngInicial]).addTo(mapa);

    mapa.on('click', function (e) {
        const latEl = document.querySelector('input[name="latitude"]');
        const lngEl = document.querySelector('input[name="longitude"]');
        latEl.value = e.latlng.lat.toFixed(7);
        lngEl.value = e.latlng.lng.toFixed(7);
        latEl.dispatchEvent(new Event('input'));
        lngEl.dispatchEvent(new Event('input'));

        if (marcador) mapa.removeLayer(marcador);
        marcador = L.marker([e.latlng.lat, e.latlng.lng]).addTo(mapa);
    });
});
</script>
@endpush
@endsection
