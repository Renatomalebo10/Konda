<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Entidade;
use App\Models\Atribuicao;
use Illuminate\Http\Request;

class EntidadeController extends Controller
{
    public function index(Request $request)
    {
        $entidades = Entidade::withCount('servicos')
            ->when($request->busca, fn ($q) => $q->where('nome', 'like', "%{$request->busca}%"))
            ->when($request->tipo, fn ($q) => $q->where('tipo', $request->tipo))
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        $atribuicoes = Atribuicao::whereIn('entidade_id', $entidades->pluck('id'))
            ->get(['entidade_id', 'status_atribuicao', 'atribuido_em', 'concluido_em']);

        $estatisticas = collect();
        foreach ((clone $entidades)->items() as $e) {
            $lista = $atribuicoes->where('entidade_id', $e->id);
            $resolvidas = $lista->where('status_atribuicao', 'concluida')->count();
            $estatisticas->put($e->id, (object) [
                'recebidas' => $lista->count(),
                'resolvidas' => $resolvidas,
                'em_aberto' => $lista->whereIn('status_atribuicao', ['encaminhada', 'em_atendimento'])->count(),
                'tempo_medio_horas' => $lista
                    ->where('status_atribuicao', 'concluida')
                    ->whereNotNull('concluido_em')
                    ->avg(fn ($a) => (float) $a->atribuido_em->diffInHours($a->concluido_em)),
            ]);
        }

        return view('admin.entidades.index', compact('entidades', 'estatisticas'));
    }

    public function create()
    {
        return view('admin.entidades.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255', 'unique:entidades,nome'],
            'tipo' => ['required', 'in:publica,privada,ong,outro'],
            'descricao' => ['nullable', 'string'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        Entidade::create($validated);

        Auditoria::registrar(auth()->id(), 'criar', 'entidades', Entidade::latest()->first()->id, $request);

        return redirect()->route('admin.entidades.index')->with('success', 'Entidade criada com sucesso.');
    }

    public function edit(Entidade $entidade)
    {
        return view('admin.entidades.edit', compact('entidade'));
    }

    public function update(Request $request, Entidade $entidade)
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255', 'unique:entidades,nome,' . $entidade->id],
            'tipo' => ['required', 'in:publica,privada,ong,outro'],
            'descricao' => ['nullable', 'string'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        $entidade->update($validated);

        Auditoria::registrar(auth()->id(), 'editar', 'entidades', $entidade->id, $request);

        return redirect()->route('admin.entidades.index')->with('success', 'Entidade atualizada com sucesso.');
    }

    public function alterarEstado(Request $request, Entidade $entidade)
    {
        $entidade->update(['ativo' => ! $entidade->ativo]);

        Auditoria::registrar(auth()->id(), $entidade->ativo ? 'ativar' : 'desativar', 'entidades', $entidade->id, $request);

        return back()->with('success', 'Entidade ' . ($entidade->ativo ? 'ativada' : 'desativada') . ' com sucesso.');
    }

    public function destroy(Request $request, Entidade $entidade)
    {
        if ($entidade->atribuicoes()->exists()) {
            $entidade->update(['ativo' => false]);
            return redirect()->route('admin.entidades.index')->with('success', 'Entidade desativada pois possui atribuições.');
        }

        Auditoria::registrar(auth()->id(), 'excluir', 'entidades', $entidade->id, $request);
        $entidade->delete();

        return redirect()->route('admin.entidades.index')->with('success', 'Entidade eliminada.');
    }
}
