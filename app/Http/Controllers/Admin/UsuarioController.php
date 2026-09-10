<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Entidade;
use App\Models\Papel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $usuarios = User::with('papel')
            ->when($request->busca, fn ($q) => $q->where(function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->busca}%")
                    ->orWhere('email', 'like', "%{$request->busca}%");
            }))
            ->when($request->papel_id, fn ($q) => $q->where('papel_id', $request->papel_id))
            ->with('entidade')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $papeis = Papel::orderBy('nome')->get();

        return view('admin.usuarios.index', compact('usuarios', 'papeis'));
    }

    public function create()
    {
        $papeis = Papel::orderBy('nome')->get();
        $entidades = Entidade::where('ativo', true)->orderBy('nome')->get();
        $papelEntidade = $papeis->firstWhere('nome', 'operador_entidade');

        $usuario = new User();
        $usuario->papel_id = $papelEntidade?->id;

        return view('admin.usuarios.create', compact('usuario', 'papeis', 'entidades', 'papelEntidade'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'papel_id' => ['required', 'exists:papeis,id'],
            'entidade_id' => ['nullable', 'exists:entidades,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'telefone' => $validated['telefone'] ?? null,
            'papel_id' => $validated['papel_id'],
            'entidade_id' => $validated['entidade_id'] ?? null,
            'password' => $validated['password'],
            'estado' => 'ativo',
        ]);

        Auditoria::registrar(auth()->id(), 'criar', 'usuarios', $usuario->id, $request);

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(User $usuario)
    {
        $papeis = Papel::orderBy('nome')->get();
        $entidades = Entidade::where('ativo', true)->orderBy('nome')->get();
        $papelEntidade = $papeis->firstWhere('nome', 'operador_entidade');

        return view('admin.usuarios.edit', compact('usuario', 'papeis', 'entidades', 'papelEntidade'));
    }

    public function update(Request $request, User $usuario)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($usuario->id)],
            'telefone' => ['nullable', 'string', 'max:30'],
            'papel_id' => ['required', 'exists:papeis,id'],
            'entidade_id' => ['nullable', 'exists:entidades,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario->name = $validated['name'];
        $usuario->email = $validated['email'];
        $usuario->telefone = $validated['telefone'] ?? null;
        $usuario->papel_id = $validated['papel_id'];
        $usuario->entidade_id = $validated['entidade_id'] ?? null;

        if (! empty($validated['password'])) {
            $usuario->password = $validated['password'];
        }

        $usuario->save();

        Auditoria::registrar(auth()->id(), 'editar', 'usuarios', $usuario->id, $request);

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuário atualizado com sucesso.');
    }

    public function alterarEstado(Request $request, User $usuario)
    {
        $usuario->update(['estado' => $usuario->estado === 'ativo' ? 'inativo' : 'ativo']);

        Auditoria::registrar(auth()->id(), 'alterar_estado', 'usuarios', $usuario->id, $request);

        return back()->with('success', "Usuário {$usuario->name} " . ($usuario->estado === 'ativo' ? 'ativado' : 'desativado') . '.');
    }

    public function destroy(Request $request, User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'Não pode eliminar a sua própria conta.');
        }

        $usuario->update(['estado' => 'inativo']);

        Auditoria::registrar(auth()->id(), 'desativar', 'usuarios', $usuario->id, $request);

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuário desativado com sucesso.');
    }
}
