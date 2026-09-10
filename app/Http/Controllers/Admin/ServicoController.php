<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Categoria;
use App\Models\Entidade;
use App\Models\Servico;
use Illuminate\Http\Request;

class ServicoController extends Controller
{
    public function index(Request $request)
    {
        $servicos = Servico::with('entidade', 'categoria')
            ->when($request->entidade_id, fn ($q) => $q->where('entidade_id', $request->entidade_id))
            ->when($request->busca, fn ($q) => $q->where('nome', 'like', "%{$request->busca}%"))
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        $entidades = Entidade::orderBy('nome')->get();

        return view('admin.servicos.index', compact('servicos', 'entidades'));
    }

    public function create()
    {
        $entidades = Entidade::where('ativo', true)->orderBy('nome')->get();
        $categorias = Categoria::where('ativo', true)->orderBy('nome')->get();

        return view('admin.servicos.create', compact('entidades', 'categorias'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'entidade_id' => ['required', 'exists:entidades,id'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'telefone' => ['nullable', 'string', 'max:30'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        Servico::create($validated);

        Auditoria::registrar(auth()->id(), 'criar', 'servicos', Servico::latest()->first()->id, $request);

        return redirect()->route('admin.servicos.index')->with('success', 'Serviço criado com sucesso.');
    }

    public function edit(Servico $servico)
    {
        $entidades = Entidade::where('ativo', true)->orderBy('nome')->get();
        $categorias = Categoria::where('ativo', true)->orderBy('nome')->get();

        return view('admin.servicos.edit', compact('servico', 'entidades', 'categorias'));
    }

    public function update(Request $request, Servico $servico)
    {
        $validated = $request->validate([
            'entidade_id' => ['required', 'exists:entidades,id'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'telefone' => ['nullable', 'string', 'max:30'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        $servico->update($validated);

        Auditoria::registrar(auth()->id(), 'editar', 'servicos', $servico->id, $request);

        return redirect()->route('admin.servicos.index')->with('success', 'Serviço atualizado com sucesso.');
    }

    public function destroy(Request $request, Servico $servico)
    {
        Auditoria::registrar(auth()->id(), 'excluir', 'servicos', $servico->id, $request);
        $servico->delete();

        return redirect()->route('admin.servicos.index')->with('success', 'Serviço eliminado.');
    }
}
