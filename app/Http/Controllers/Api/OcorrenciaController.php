<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Ocorrencia;
use App\Models\OcorrenciaAnexo;
use App\Models\OcorrenciaHistorico;
use App\Models\Confirmacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OcorrenciaController extends Controller
{
    public function index(Request $request)
    {
        $query = Ocorrencia::with(['categoria', 'bairro.municipio'])
            ->when($request->categoria_id, fn ($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->prioridade, fn ($q) => $q->where('prioridade', $request->prioridade))
            ->when($request->bairro_id, fn ($q) => $q->where('bairro_id', $request->bairro_id));

        return response()->json(
            $query->latest()->paginate($request->per_page ?? 15)
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'categoria_id' => ['required', 'exists:categorias,id'],
            'descricao' => ['required', 'string', 'min:10', 'max:5000'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'bairro_id' => ['nullable', 'exists:bairros,id'],
        ]);

        $ocorrencia = Ocorrencia::create([
            'protocolo' => $this->gerarProtocolo(),
            'usuario_id' => $request->user()->id,
            'categoria_id' => $validated['categoria_id'],
            'bairro_id' => $validated['bairro_id'] ?? null,
            'descricao' => $validated['descricao'],
            'endereco' => $validated['endereco'] ?? null,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'prioridade' => Categoria::find($validated['categoria_id'])?->prioridade_padrao ?? 'media',
            'confianca' => 'media',
            'status' => 'pendente',
        ]);

        OcorrenciaHistorico::create([
            'ocorrencia_id' => $ocorrencia->id,
            'usuario_id' => $request->user()->id,
            'estado_anterior' => null,
            'estado_novo' => 'pendente',
            'observacao' => 'Ocorrência registada pelo cidadão.',
        ]);

        return response()->json($ocorrencia, 201);
    }

    public function show(int $id)
    {
        $ocorrencia = Ocorrencia::with([
            'categoria', 'bairro.municipio.provincia', 'anexos',
            'historico.usuario', 'confirmacoes.usuario', 'atribuicoes.entidade', 'atribuicoes.servico'
        ])->findOrFail($id);

        return response()->json($ocorrencia);
    }

    public function confirmar(Request $request, int $id)
    {
        $ocorrencia = Ocorrencia::findOrFail($id);

        $validated = $request->validate([
            'tipo' => ['required', 'in:confirmar,rejeitar,complementar'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $jaConfirmou = Confirmacao::where('ocorrencia_id', $id)
            ->where('usuario_id', $request->user()->id)
            ->where('tipo', $validated['tipo'])
            ->exists();

        if ($jaConfirmou) {
            return response()->json(['message' => 'Já confirmou esta ocorrência.'], 422);
        }

        $confirmacao = Confirmacao::create([
            'ocorrencia_id' => $id,
            'usuario_id' => $request->user()->id,
            'tipo' => $validated['tipo'],
            'observacao' => $validated['observacao'] ?? null,
        ]);

        return response()->json($confirmacao, 201);
    }

    public function historico(int $id)
    {
        return response()->json(OcorrenciaHistorico::where('ocorrencia_id', $id)
            ->with('usuario:id,name')
            ->orderBy('id')
            ->get());
    }

    public function anexar(Request $request, int $id)
    {
        $ocorrencia = Ocorrencia::findOrFail($id);

        $request->validate([
            'anexo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4', 'max:10240'],
        ]);

        $file = $request->file('anexo');
        $caminho = $file->store('anexos/' . $id, 'public');

        $anexo = OcorrenciaAnexo::create([
            'ocorrencia_id' => $id,
            'caminho' => $caminho,
            'nome_original' => $file->getClientOriginalName(),
            'tipo' => $file->getMimeType(),
            'tamanho' => $file->getSize(),
            'hash_arquivo' => hash_file('sha256', $file->getRealPath()),
        ]);

        return response()->json($anexo, 201);
    }

    public function categorias()
    {
        return response()->json(Categoria::where('ativo', true)->get());
    }

    public function bairros()
    {
        return response()->json(Bairro::with('municipio')->get());
    }

    private function gerarProtocolo(): string
    {
        $data = now();
        $numero = str_pad((Ocorrencia::max('id') ?? 0) + 1, 5, '0', STR_PAD_LEFT);

        return "KON-{$data->format('Ymd')}-{$numero}";
    }
}
