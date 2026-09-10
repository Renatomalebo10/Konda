<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Configuracao;
use App\Models\Ocorrencia;
use Illuminate\Http\Request;

class ConfiguracaoController extends Controller
{
    public function index()
    {
        $configuracoes = [
            'nome_sistema' => Configuracao::get('nome_sistema', 'KONDA'),
            'email_contacto' => Configuracao::get('email_contacto', ''),
            'telefone_contacto' => Configuracao::get('telefone_contacto', ''),
            'endereco_sistema' => Configuracao::get('endereco_sistema', ''),
            'limite_anexo_mb' => Configuracao::get('limite_anexo_mb', '10'),
            'paginacao_padrao' => Configuracao::get('paginacao_padrao', '15'),
            'prazo_critica_horas' => Configuracao::get('prazo_critica_horas', '24'),
            'prazo_alta_horas' => Configuracao::get('prazo_alta_horas', '48'),
            'prazo_media_horas' => Configuracao::get('prazo_media_horas', '72'),
            'prazo_baixa_horas' => Configuracao::get('prazo_baixa_horas', '120'),
        ];

        return view('admin.configuracoes.index', compact('configuracoes'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nome_sistema' => ['required', 'string', 'max:255'],
            'email_contacto' => ['nullable', 'email', 'max:255'],
            'telefone_contacto' => ['nullable', 'string', 'max:30'],
            'endereco_sistema' => ['nullable', 'string', 'max:255'],
            'limite_anexo_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'paginacao_padrao' => ['required', 'integer', 'min:5', 'max:100'],
            'prazo_critica_horas' => ['required', 'integer', 'min:1', 'max:720'],
            'prazo_alta_horas' => ['required', 'integer', 'min:1', 'max:1440'],
            'prazo_media_horas' => ['required', 'integer', 'min:1', 'max:2160'],
            'prazo_baixa_horas' => ['required', 'integer', 'min:1', 'max:4320'],
        ]);

        foreach ($validated as $chave => $valor) {
            Configuracao::set($chave, $valor);
        }

        Auditoria::registrar(auth()->id(), 'editar', 'configuracoes', null, $request);

        return back()->with('success', 'Configurações atualizadas com sucesso.');
    }
}
