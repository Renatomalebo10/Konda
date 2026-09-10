<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entidade;
use App\Models\Ocorrencia;
use Illuminate\Http\Request;

class MapaController extends Controller
{
    public function ocorrencias(Request $request)
    {
        $query = Ocorrencia::with(['categoria', 'bairro.municipio'])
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
            ->when($request->data_fim, fn ($q) => $q->whereDate('created_at', '<=', $request->data_fim));

        return response()->json($query->limit(1000)->get());
    }

    public function entidades()
    {
        return response()->json(Entidade::with('servicos')
            ->where('ativo', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get());
    }
}
