<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Entidade;
use App\Models\Municipio;
use App\Models\Ocorrencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RelatorioController extends Controller
{
    public function index(Request $request)
    {
        $periodo = $request->get('periodo', '30');
        $dataInicio = $request->get('data_inicio');
        $dataFim = $request->get('data_fim');

        $query = Ocorrencia::consultaPara(auth()->user())
            ->when($dataInicio, fn ($q) => $q->whereDate('created_at', '>=', $dataInicio))
            ->when($dataFim, fn ($q) => $q->whereDate('created_at', '<=', $dataFim))
            ->when($request->municipio_id, fn ($q) => $q->whereHas('bairro', fn ($qb) => $qb->where('municipio_id', $request->municipio_id)))
            ->when($request->bairro_id, fn ($q) => $q->where('bairro_id', $request->bairro_id))
            ->when($request->categoria_id, fn ($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->prioridade, fn ($q) => $q->where('prioridade', $request->prioridade))
            ->when($request->status, fn ($q) => $q->where('status', $request->status));

        $total = (clone $query)->count();
        $resolvidas = (clone $query)->where('status', 'resolvida')->count();
        $pendentes = (clone $query)->whereIn('status', ['pendente', 'em_analise'])->count();
        $criticas = (clone $query)->where('prioridade', 'critica')->whereNotIn('status', ['resolvida', 'cancelada', 'rejeitada'])->count();

        $totalHoras = 0;
        $countHoras = 0;
        (clone $query)->where('status', 'resolvida')
            ->whereNotNull('resolvido_em')
            ->select('created_at', 'resolvido_em')
            ->get()
            ->each(function ($o) use (&$totalHoras, &$countHoras) {
                $totalHoras += $o->created_at->diffInHours($o->resolvido_em);
                $countHoras++;
            });

        $tempoMedio = $countHoras > 0 ? $totalHoras / $countHoras : 0;

        $taxaResolucao = $total > 0 ? round(($resolvidas / $total) * 100, 1) : 0;

        $porCategoria = (clone $query)->select('categorias.nome', DB::raw('COUNT(*) as total'))
            ->join('categorias', 'categorias.id', '=', 'ocorrencias.categoria_id')
            ->groupBy('categorias.id', 'categorias.nome')
            ->orderByDesc('total')
            ->get();

        $porMunicipio = (clone $query)->select('municipios.nome', DB::raw('COUNT(*) as total'))
            ->join('bairros', 'bairros.id', '=', 'ocorrencias.bairro_id')
            ->join('municipios', 'municipios.id', '=', 'bairros.municipio_id')
            ->groupBy('municipios.id', 'municipios.nome')
            ->orderByDesc('total')
            ->get();

        $porStatus = (clone $query)->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($s) => [$s->status => $s->total]);

        $filtros = [
            'categorias' => Categoria::orderBy('nome')->get(),
            'municipios' => Municipio::orderBy('nome')->get(),
            'bairros' => Bairro::orderBy('nome')->get(),
            'entidades' => Entidade::orderBy('nome')->get(),
        ];

        $queryFiltrada = (clone $query)->with(['categoria', 'bairro.municipio'])->latest()->paginate(15)->withQueryString();

        return view('admin.relatorios.index', compact(
            'total', 'resolvidas', 'pendentes', 'criticas', 'tempoMedio', 'taxaResolucao',
            'porCategoria', 'porMunicipio', 'porStatus', 'filtros', 'queryFiltrada'
        ));
    }

    public function exportar(Request $request)
    {
        $formato = $request->get('formato', 'csv');

        $dataInicio = $request->get('data_inicio');
        $dataFim = $request->get('data_fim');

        $query = Ocorrencia::consultaPara(auth()->user())
            ->with(['categoria', 'bairro.municipio'])
            ->when($dataInicio, fn ($q) => $q->whereDate('created_at', '>=', $dataInicio))
            ->when($dataFim, fn ($q) => $q->whereDate('created_at', '<=', $dataFim))
            ->when($request->municipio_id, fn ($q) => $q->whereHas('bairro', fn ($qb) => $qb->where('municipio_id', $request->municipio_id)))
            ->when($request->bairro_id, fn ($q) => $q->where('bairro_id', $request->bairro_id))
            ->when($request->categoria_id, fn ($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->prioridade, fn ($q) => $q->where('prioridade', $request->prioridade))
            ->when($request->status, fn ($q) => $q->where('status', $request->status));

        $ocorrencias = $query->get();

        if ($formato === 'pdf') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.relatorios.pdf', compact('ocorrencias'));
            return $pdf->download('relatorio-konda-' . now()->format('Ymd-His') . '.pdf');
        }

        $filename = 'relatorio-konda-' . now()->format('Ymd-His') . '.csv';
        $handle = fopen('php://temp', 'w');
        fputcsv($handle, ['Protocolo', 'Categoria', 'Prioridade', 'Estado', 'Bairro', 'Município', 'Descrição', 'Data']);

        foreach ($ocorrencias as $o) {
            fputcsv($handle, [
                $o->protocolo,
                $o->categoria?->nome,
                $o->prioridade_label,
                $o->status_label,
                $o->bairro?->nome,
                $o->bairro?->municipio?->nome,
                $o->descricao,
                $o->created_at->format('d/m/Y H:i'),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ]);
    }
}
