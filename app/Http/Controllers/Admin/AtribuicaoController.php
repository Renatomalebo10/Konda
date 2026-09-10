<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entidade;
use App\Models\Ocorrencia;
use App\Services\OcorrenciaService;
use Illuminate\Http\Request;

class AtribuicaoController extends Controller
{
    protected $service;

    public function __construct(OcorrenciaService $service)
    {
        $this->service = $service;
    }

    public function create(Ocorrencia $ocorrencia)
    {
        $this->authorize('encaminhar', $ocorrencia);

        $entidades = Entidade::with('servicos')->where('ativo', true)->orderBy('nome')->get();

        return view('admin.ocorrencias.encaminhar', compact('ocorrencia', 'entidades'));
    }

    public function store(Request $request, Ocorrencia $ocorrencia)
    {
        $this->authorize('encaminhar', $ocorrencia);

        $validated = $request->validate([
            'entidade_id' => ['required', 'exists:entidades,id'],
            'servico_id' => ['nullable', 'exists:servicos,id'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $entidade = Entidade::findOrFail($validated['entidade_id']);

        $this->service->encaminhar(
            $ocorrencia,
            $entidade,
            $validated['servico_id'] ?? null,
            $validated['observacao'] ?? null,
            auth()->user(),
            $request
        );

        return redirect()->route('admin.ocorrencias.show', $ocorrencia)
            ->with('success', "Ocorrência {$ocorrencia->protocolo} encaminhada com sucesso.");
    }
}
