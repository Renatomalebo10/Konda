<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Entidade;
use App\Models\Ocorrencia;
use App\Models\OcorrenciaAnexo;
use App\Models\OcorrenciaHistorico;
use App\Services\OcorrenciaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OcorrenciaController extends Controller
{
    protected $service;

    public function __construct(OcorrenciaService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Ocorrencia::class);

        $query = Ocorrencia::consultaPara(auth()->user())
            ->with(['categoria', 'bairro.municipio'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->prioridade, fn ($q) => $q->where('prioridade', $request->prioridade))
            ->when($request->categoria_id, fn ($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->protocolo, fn ($q) => $q->where('protocolo', 'like', "%{$request->protocolo}%"))
            ->when($request->busca, function ($q) use ($request) {
                $q->where(function ($query) use ($request) {
                    $query->where('protocolo', 'like', "%{$request->busca}%")
                        ->orWhere('descricao', 'like', "%{$request->busca}%")
                        ->orWhere('endereco', 'like', "%{$request->busca}%");
                });
            });

        $ocorrencias = $query->latest()->paginate(15)->withQueryString();

        $categorias = Categoria::orderBy('nome')->get();

        return view('admin.ocorrencias.index', compact('ocorrencias', 'categorias'));
    }

    public function show(Ocorrencia $ocorrencia)
    {
        $this->authorize('view', $ocorrencia);

        $ocorrencia->load([
            'categoria', 'bairro.municipio.provincia', 'anexos',
            'historico.usuario:id,name', 'confirmacoes.usuario:id,name',
            'atribuicoes.entidade', 'atribuicoes.servico', 'atribuicoes.operador:id,name',
            'entidadeAtual',
        ]);

        $entidades = Entidade::where('ativo', true)->orderBy('nome')->get();
        $statusTransicoes = $this->transicoesPossiveis($ocorrencia->status);

        return view('admin.ocorrencias.show', compact('ocorrencia', 'entidades', 'statusTransicoes'));
    }

    public function relatorio(Ocorrencia $ocorrencia)
    {
        $this->authorize('view', $ocorrencia);

        $ocorrencia->load([
            'categoria', 'bairro.municipio.provincia',
            'historico.usuario:id,name',
            'atribuicoes.entidade', 'atribuicoes.servico', 'atribuicoes.operador:id,name',
            'anexos',
        ]);

        $anexosImagens = $ocorrencia->anexos
            ->filter(fn ($a) => str_starts_with($a->tipo, 'image/'))
            ->map(function ($a) {
                $caminho = storage_path('app/public/' . $a->caminho);
                $dados = file_exists($caminho) ? @file_get_contents($caminho) : null;

                $a->dados_imagem = $dados !== false && $dados !== null
                    ? 'data:image/png;base64,' . base64_encode($dados)
                    : null;

                return $a;
            });

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.ocorrencias.relatorio_pdf', compact('ocorrencia', 'anexosImagens'));
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        return $pdf->download('relatorio-' . strtolower($ocorrencia->protocolo) . '-' . now()->format('Ymd-His') . '.pdf');
    }

    public function edit(Ocorrencia $ocorrencia)
    {
        $this->authorize('update', $ocorrencia);

        $categorias = Categoria::where('ativo', true)->orderBy('nome')->get();
        $bairros = Bairro::with('municipio')->orderBy('nome')->get();

        return view('admin.ocorrencias.edit', compact('ocorrencia', 'categorias', 'bairros'));
    }

    public function update(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('update', $ocorrencia);

        $validated = $request->validate([
            'categoria_id' => ['required', 'exists:categorias,id'],
            'descricao' => ['required', 'string', 'min:10'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'bairro_id' => ['nullable', 'exists:bairros,id'],
        ]);

        $ocorrencia->update($validated);

        Auditoria::registrar(auth()->id(), 'editar', 'ocorrencias', $ocorrencia->id, $request);

        return redirect()->route('admin.ocorrencias.show', $ocorrencia)
            ->with('success', 'Ocorrência atualizada com sucesso.');
    }

    public function validar(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('validar', $ocorrencia);

        $request->validate([
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->alterarEstado(
            $ocorrencia,
            'validada',
            $request->observacao ?? 'Ocorrência validada pelo operador.',
            auth()->user(),
            $request
        );

        return back()->with('success', "Ocorrência {$ocorrencia->protocolo} validada com sucesso.");
    }

    public function alterarEstado(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('atualizarEstado', $ocorrencia);

        $request->validate([
            'estado' => ['required', 'in:pendente,em_analise,validada,encaminhada,em_atendimento,resolvida,rejeitada,cancelada'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->alterarEstado(
            $ocorrencia,
            $request->estado,
            $request->observacao,
            auth()->user(),
            $request
        );

        return back()->with('success', "Estado da ocorrência alterado para '{$ocorrencia->fresh()->status_label}'.");
    }

    public function alterarPrioridade(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('alterarPrioridade', $ocorrencia);

        $request->validate([
            'prioridade' => ['required', 'in:critica,alta,media,baixa'],
        ]);

        $this->service->alterarPrioridade(
            $ocorrencia,
            $request->prioridade,
            auth()->user(),
            $request
        );

        return back()->with('success', 'Prioridade alterada com sucesso.');
    }

    public function anexar(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('atender', $ocorrencia);

        $request->validate([
            'anexo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,mp4', 'max:10240'],
        ]);

        $file = $request->file('anexo');
        $caminho = $file->store('anexos/' . $ocorrencia->id, 'public');

        OcorrenciaAnexo::create([
            'ocorrencia_id' => $ocorrencia->id,
            'caminho' => $caminho,
            'nome_original' => $file->getClientOriginalName(),
            'tipo' => $file->getMimeType(),
            'tamanho' => $file->getSize(),
            'hash_arquivo' => hash_file('sha256', $file->getRealPath()),
        ]);

        Auditoria::registrar(auth()->id(), 'anexar_arquivo', 'ocorrencias', $ocorrencia->id, $request);

        return back()->with('success', 'Arquivo anexado com sucesso.');
    }

    public function destroy(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('update', $ocorrencia);

        Auditoria::registrar(auth()->id(), 'excluir', 'ocorrencias', $ocorrencia->id, $request);

        $protocolo = $ocorrencia->protocolo;
        $ocorrencia->delete();

        return redirect()->route('admin.ocorrencias.index')
            ->with('success', "Ocorrência {$protocolo} eliminada.");
    }

    public function aceitarAtendimento(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('aceitar', $ocorrencia);

        $validated = $request->validate([
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->aceitarAtendimento(
            $ocorrencia,
            $validated['observacao'] ?? null,
            auth()->user(),
            $request
        );

        return back()->with('success', "Atendimento aceite — a ocorrência {$ocorrencia->protocolo} está agora em atendimento pela sua entidade.");
    }

    public function resolver(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('resolver', $ocorrencia);

        $validated = $request->validate([
            'descricao_resolucao' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->service->resolver(
            $ocorrencia,
            $validated['descricao_resolucao'],
            auth()->user(),
            $request
        );

        return back()->with('success', "Ocorrência {$ocorrencia->protocolo} marcada como resolvida.");
    }

    public function registrarObservacao(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('atender', $ocorrencia);

        $validated = $request->validate([
            'descricao' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->service->registrarObservacao(
            $ocorrencia,
            $validated['descricao'],
            auth()->user(),
            $request
        );

        return back()->with('success', 'Observação registada com sucesso.');
    }

    private function transicoesPossiveis(string $status): array
    {
        $mapa = [
            'pendente' => ['em_analise', 'validada', 'rejeitada', 'cancelada'],
            'em_analise' => ['validada', 'pendente', 'rejeitada', 'cancelada'],
            'validada' => ['encaminhada', 'em_atendimento', 'rejeitada', 'cancelada'],
            'encaminhada' => ['em_atendimento', 'validada', 'cancelada'],
            'em_atendimento' => ['resolvida', 'encaminhada', 'cancelada'],
            'resolvida' => [],
            'rejeitada' => ['pendente'],
            'cancelada' => ['pendente'],
        ];

        return array_map(
            fn ($s) => ['valor' => $s, 'label' => Ocorrencia::STATUS[$s]],
            $mapa[$status] ?? []
        );
    }
}
