<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Municipio;
use App\Models\Ocorrencia;
use Illuminate\Http\Request;

class MapaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::where('ativo', true)->orderBy('nome')->get();
        $municipios = Municipio::with('bairros')->whereHas('provincia', fn ($q) => $q->where('nome', 'Luanda'))->get();
        $bairros = Bairro::orderBy('nome')->get();

        return view('admin.mapa.index', compact('categorias', 'municipios', 'bairros'));
    }

    public function dados(Request $request)
    {
        $request->validate([
            'bbox' => ['nullable', 'string'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'prioridade' => ['nullable', 'in:critica,alta,media,baixa'],
            'status' => ['nullable', 'string'],
            'municipio_id' => ['nullable', 'exists:municipios,id'],
            'bairro_id' => ['nullable', 'exists:bairros,id'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
        ]);

        $user = auth()->user();

        $ocorrencias = Ocorrencia::consultaPara($user)
            ->with('categoria', 'bairro.municipio')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($request->bbox, function ($q) use ($request) {
                [$minLng, $minLat, $maxLng, $maxLat] = explode(',', $request->bbox);
                return $q->whereBetween('longitude', [$minLng, $maxLng])
                    ->whereBetween('latitude', [$minLat, $maxLat]);
            })
            ->when($request->categoria_id, fn ($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->prioridade, fn ($q) => $q->where('prioridade', $request->prioridade))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->bairro_id, fn ($q) => $q->where('bairro_id', $request->bairro_id))
            ->when($request->data_inicio, fn ($q) => $q->whereDate('created_at', '>=', $request->data_inicio))
            ->when($request->data_fim, fn ($q) => $q->whereDate('created_at', '<=', $request->data_fim))
            ->limit(1000)
            ->get();

        return response()->json([
            'ocorrencias' => $ocorrencias,
        ]);
    }
}
