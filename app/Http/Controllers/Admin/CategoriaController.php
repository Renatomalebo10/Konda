<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::withCount('ocorrencias')->orderBy('nome')->paginate(15);

        return view('admin.categorias.index', compact('categorias'));
    }

    public function create()
    {
        return view('admin.categorias.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255', 'unique:categorias,nome'],
            'descricao' => ['nullable', 'string'],
            'icone' => ['nullable', 'string', 'max:10'],
            'prioridade_padrao' => ['required', 'in:critica,alta,media,baixa'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        Categoria::create($validated);

        Auditoria::registrar(auth()->id(), 'criar', 'categorias', Categoria::latest()->first()->id, $request);

        return redirect()->route('admin.categorias.index')->with('success', 'Categoria criada com sucesso.');
    }

    public function edit(Categoria $categoria)
    {
        return view('admin.categorias.edit', compact('categoria'));
    }

    public function update(Request $request, Categoria $categoria)
    {
        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255', 'unique:categorias,nome,' . $categoria->id],
            'descricao' => ['nullable', 'string'],
            'icone' => ['nullable', 'string', 'max:10'],
            'prioridade_padrao' => ['required', 'in:critica,alta,media,baixa'],
        ]);

        $validated['ativo'] = $request->boolean('ativo');
        $categoria->update($validated);

        Auditoria::registrar(auth()->id(), 'editar', 'categorias', $categoria->id, $request);

        return redirect()->route('admin.categorias.index')->with('success', 'Categoria atualizada com sucesso.');
    }

    public function destroy(Request $request, Categoria $categoria)
    {
        if ($categoria->ocorrencias()->exists()) {
            $categoria->update(['ativo' => false]);

            return redirect()->route('admin.categorias.index')
                ->with('success', 'Categoria desativada pois possui ocorrências associadas.');
        }

        Auditoria::registrar(auth()->id(), 'excluir', 'categorias', $categoria->id, $request);
        $categoria->delete();

        return redirect()->route('admin.categorias.index')->with('success', 'Categoria eliminada.');
    }
}
