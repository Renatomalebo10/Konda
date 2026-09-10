<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notificacao;
use Illuminate\Http\Request;

class NotificacaoController extends Controller
{
    public function index()
    {
        $notificacoes = Notificacao::with('ocorrencia')
            ->where('usuario_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('admin.notificacoes.index', compact('notificacoes'));
    }

    public function marcarComoLida(Notificacao $notificacao)
    {
        if ($notificacao->usuario_id !== auth()->id()) {
            abort(403);
        }

        $notificacao->update(['lida_em' => now()]);

        if ($notificacao->ocorrencia_id) {
            return redirect()->route('admin.ocorrencias.show', $notificacao->ocorrencia_id);
        }

        return back();
    }
}
