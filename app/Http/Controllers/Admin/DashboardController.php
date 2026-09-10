<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Ocorrencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected $service;

    public function __construct(\App\Services\OcorrenciaService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user?->temPermissao('atender_ocorrencias') && $user->entidade_id) {
            return $this->dashboardEntidade($request, $user);
        }

        $total = Ocorrencia::count();
        $hoje = Ocorrencia::whereDate('created_at', today())->count();
        $pendentes = Ocorrencia::where('status', 'pendente')->count();
        $emAnalise = Ocorrencia::where('status', 'em_analise')->count();
        $validadas = Ocorrencia::where('status', 'validada')->count();
        $encaminhadas = Ocorrencia::where('status', 'encaminhada')->count();
        $emAtendimento = Ocorrencia::where('status', 'em_atendimento')->count();
        $resolvidas = Ocorrencia::where('status', 'resolvida')->count();
        $criticas = Ocorrencia::where('prioridade', 'critica')->whereNotIn('status', ['resolvida', 'cancelada', 'rejeitada'])->count();

        $totalHoras = 0;
        $countHoras = 0;
        Ocorrencia::where('status', 'resolvida')
            ->whereNotNull('resolvido_em')
            ->select('created_at', 'resolvido_em')
            ->get()
            ->each(function ($o) use (&$totalHoras, &$countHoras) {
                $totalHoras += $o->created_at->diffInHours($o->resolvido_em);
                $countHoras++;
            });

        $tempoMedio = $countHoras > 0 ? $totalHoras / $countHoras : 0;

        $taxaResolucao = $total > 0 ? round(($resolvidas / $total) * 100, 1) : 0;

        $porCategoria = Ocorrencia::select('categorias.nome', DB::raw('COUNT(*) as total'))
            ->join('categorias', 'categorias.id', '=', 'ocorrencias.categoria_id')
            ->groupBy('categorias.id', 'categorias.nome')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $porStatus = Ocorrencia::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($s) => [$s->status => $s->total]);

        $porMunicipio = Ocorrencia::select('municipios.nome', DB::raw('COUNT(*) as total'))
            ->join('bairros', 'bairros.id', '=', 'ocorrencias.bairro_id')
            ->join('municipios', 'municipios.id', '=', 'bairros.municipio_id')
            ->groupBy('municipios.id', 'municipios.nome')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $periodo = $request->get('periodo', '30');
        $evolucao = $this->evolucaoTemporal((int) $periodo);

        $tempoMedioEvolucao = $this->tempoMedioEvolucao();

        $recentes = Ocorrencia::with(['categoria', 'bairro.municipio'])
            ->latest()
            ->limit(8)
            ->get();

        $entidadeAtrasos = \App\Models\Atribuicao::whereIn('status_atribuicao', ['encaminhada', 'em_atendimento'])
            ->get(['entidade_id', 'atribuido_em'])
            ->groupBy('entidade_id')
            ->map(function ($grupo, $id) {
                $emAberto = $grupo->count();
                $atrasadas = $grupo->filter(fn ($a) => $a->atribuido_em->lt(now()->subHours(48)))->count();

                return (object) ['id' => (int) $id, 'em_aberto' => $emAberto, 'atrasadas' => $atrasadas];
            })
            ->values()
            ->sortByDesc(fn ($a) => [$a->atrasadas, $a->em_aberto])
            ->map(function ($a) {
                $a->nome = \App\Models\Entidade::find($a->id)?->nome ?? '—';
                $a->ativo = (bool) \App\Models\Entidade::find($a->id)?->ativo;

                return $a;
            })
            ->values();

        $mapaOcorrencias = Ocorrencia::with('categoria')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->limit(500)
            ->get();

        return view('admin.dashboard', compact(
            'total', 'hoje', 'pendentes', 'emAnalise', 'validadas', 'encaminhadas',
            'emAtendimento', 'resolvidas', 'criticas', 'tempoMedio', 'taxaResolucao',
            'porCategoria', 'porStatus', 'porMunicipio', 'evolucao',
            'tempoMedioEvolucao', 'recentes', 'mapaOcorrencias', 'periodo', 'entidadeAtrasos'
        ));
    }

    private function dashboardEntidade(Request $request, $user)
    {
        $entidadeId = $user->entidade_id;

        $recebidas = Ocorrencia::consultaPara($user)->count();
        $novas = Ocorrencia::consultaPara($user)->where('status', 'encaminhada')->count();
        $pendentes = Ocorrencia::consultaPara($user)->whereIn('status', ['pendente', 'em_analise', 'validada', 'encaminhada'])->count();
        $emAtendimento = Ocorrencia::consultaPara($user)->where('status', 'em_atendimento')->count();
        $resolvidas = Ocorrencia::consultaPara($user)->where('status', 'resolvida')->count();
        $criticas = Ocorrencia::consultaPara($user)->where('prioridade', 'critica')
            ->whereNotIn('status', ['resolvida', 'cancelada', 'rejeitada'])->count();

        $atrasadas = $this->service->atrasadas($entidadeId);

        $recentes = Ocorrencia::consultaPara($user)
            ->with(['categoria', 'bairro.municipio', 'entidadeAtual'])
            ->latest()
            ->limit(10)
            ->get();

        $tempoMedio = 0;
        $resolvido = Ocorrencia::consultaPara($user)->where('status', 'resolvida')->whereNotNull('resolvido_em')->get(['created_at', 'resolvido_em']);
        if ($resolvido->isNotEmpty()) {
            $tempoMedio = $resolvido->avg(fn ($o) => $o->created_at->diffInHours($o->resolvido_em));
        }

        $porStatus = Ocorrencia::consultaPara($user)->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->get()->mapWithKeys(fn ($s) => [$s->status => $s->total]);

        $porCategoria = Ocorrencia::consultaPara($user)->select('categorias.nome', DB::raw('COUNT(*) as total'))
            ->join('categorias', 'categorias.id', '=', 'ocorrencias.categoria_id')
            ->groupBy('categorias.id', 'categorias.nome')->orderByDesc('total')->limit(6)->get();

        $mapaOcorrencias = Ocorrencia::consultaPara($user)
            ->with('categoria')
            ->whereNotNull('latitude')->whereNotNull('longitude')->latest()->limit(500)->get();

        return view('admin.dashboard_entidade', compact(
            'recebidas', 'novas', 'pendentes', 'emAtendimento', 'resolvidas', 'criticas',
            'atrasadas', 'recentes', 'tempoMedio', 'porStatus', 'porCategoria', 'mapaOcorrencias'
        ));
    }

    private function evolucaoTemporal(int $dias): array
    {
        $query = Ocorrencia::select(
                DB::raw('DATE(created_at) as data'),
                DB::raw('COUNT(*) as total')
            )
            ->where('created_at', '>=', now()->subDays($dias))
            ->groupBy('data')
            ->orderBy('data')
            ->pluck('total', 'data')
            ->toArray();

        $resultado = [];
        for ($i = $dias; $i >= 0; $i--) {
            $data = now()->subDays($i)->format('Y-m-d');
            $resultado[$data] = $query[$data] ?? 0;
        }

        return $resultado;
    }

    private function tempoMedioEvolucao(): array
    {
        $porSemana = Ocorrencia::where('status', 'resolvida')
            ->whereNotNull('resolvido_em')
            ->where('created_at', '>=', now()->subWeeks(12))
            ->select('created_at', 'resolvido_em')
            ->get()
            ->groupBy(fn ($o) => $o->created_at->isoWeek());

        $labels = [];
        $valores = [];

        foreach ($porSemana as $semana => $ocorrencias) {
            $media = $ocorrencias->avg(fn ($o) => $o->created_at->diffInHours($o->resolvido_em));
            $labels[] = 'S' . $semana;
            $valores[] = round((float) $media, 1);
        }

        return ['labels' => $labels, 'valores' => $valores];
    }
}
