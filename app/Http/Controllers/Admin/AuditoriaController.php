<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $auditorias = Auditoria::with('usuario:id,name')
            ->when($request->busca, fn ($q) => $q->where('acao', 'like', "%{$request->busca}%"))
            ->when($request->usuario_id, fn ($q) => $q->where('usuario_id', $request->usuario_id))
            ->when($request->recurso, fn ($q) => $q->where('recurso', $request->recurso))
            ->when($request->data_inicio, fn ($q) => $q->whereDate('created_at', '>=', $request->data_inicio))
            ->when($request->data_fim, fn ($q) => $q->whereDate('created_at', '<=', $request->data_fim))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $recursoUnico = Auditoria::select('recurso')->distinct()->pluck('recurso');

        return view('admin.auditoria.index', compact('auditorias', 'recursoUnico'));
    }
}
