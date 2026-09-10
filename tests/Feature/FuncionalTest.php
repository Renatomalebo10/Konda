<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Entidade;
use App\Models\Notificacao;
use App\Models\Ocorrencia;
use App\Models\Papel;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuncionalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@konda.ao')->first();
        $this->actingAs($this->admin);
    }

    public function test_dashboard_carregua(): void
    {
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_mapa_carregua(): void
    {
        $this->get(route('admin.mapa'))->assertOk();
        $this->get(route('admin.mapa.dados'))->assertOk()->assertJsonStructure(['ocorrencias']);
    }

    public function test_relatorio_pdf_por_ocorrencia(): void
    {
        $ocorrencia = Ocorrencia::first();
        $ocorrencia->update(['latitude' => null, 'longitude' => null]);

        $this->get(route('admin.ocorrencias.relatorio', $ocorrencia))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString(
            'Relatório de Ocorrência',
            view('admin.ocorrencias.relatorio_pdf', compact('ocorrencia'))->render()
        );
    }

    public function test_todas_as_paginas_admin_funcionam(): void
    {
        $rotas = [
            'admin.categorias.index',
            'admin.usuarios.index',
            'admin.entidades.index',
            'admin.servicos.index',
            'admin.relatorios.index',
            'admin.notificacoes.index',
            'admin.auditoria.index',
            'admin.configuracoes.index',
            'admin.ocorrencias.index',
        ];

        foreach ($rotas as $rota) {
            $this->get(route($rota))->assertOk("A rota {$rota} falhou");
        }
    }

    public function test_criar_editar_eliminar_categoria(): void
    {
        $this->post(route('admin.categorias.store'), [
            'nome' => 'Furto test',
            'icone' => '🛑',
            'descricao' => 'Teste',
            'prioridade_padrao' => 'media',
            'ativo' => '1',
        ])->assertRedirect();

        $cat = Categoria::where('nome', 'Furto test')->first();
        $this->assertNotNull($cat);

        $this->put(route('admin.categorias.update', $cat), [
            'nome' => 'Furto test 2',
            'icone' => '🛑',
            'prioridade_padrao' => 'alta',
            'ativo' => '1',
        ])->assertRedirect();
        $this->assertEquals('Furto test 2', $cat->fresh()->nome);

        $this->delete(route('admin.categorias.destroy', $cat))->assertRedirect();
        $this->assertDatabaseMissing('categorias', ['id' => $cat->id]);
    }

    public function test_criar_editar_usuario(): void
    {
        $papel = Papel::where('nome', 'operador_entidade')->first();

        $this->post(route('admin.usuarios.store'), [
            'name' => 'Novo Operador',
            'email' => 'novo@konda.ao',
            'telefone' => '923456789',
            'papel_id' => $papel->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();

        $user = User::where('email', 'novo@konda.ao')->first();
        $this->assertNotNull($user);

        $this->put(route('admin.usuarios.update', $user), [
            'name' => 'Novo Operador 2',
            'email' => 'novo@konda.ao',
            'papel_id' => $papel->id,
        ])->assertRedirect();
        $this->assertEquals('Novo Operador 2', $user->fresh()->name);

        $this->patch(route('admin.usuarios.estado', $user))->assertRedirect();
        $this->assertEquals('inativo', $user->fresh()->estado);
    }

    public function test_criar_editar_entidade_e_servico(): void
    {
        $this->post(route('admin.entidades.store'), [
            'nome' => 'Bombeiros Test',
            'tipo' => 'publica',
            'descricao' => 'Teste',
            'telefone' => '928111222',
            'ativo' => '1',
        ])->assertRedirect();

        $ent = Entidade::where('nome', 'Bombeiros Test')->first();
        $this->assertNotNull($ent);

        $this->post(route('admin.servicos.store'), [
            'entidade_id' => $ent->id,
            'nome' => 'Resgate',
            'descricao' => 'Serviço',
            'ativo' => '1',
        ])->assertRedirect();

        $serv = Servico::where('nome', 'Resgate')->first();
        $this->assertNotNull($serv);

        $this->delete(route('admin.servicos.destroy', $serv))->assertRedirect();
        $this->assertDatabaseMissing('servicos', ['id' => $serv->id]);
    }

    public function test_workflow_ocorrencia(): void
    {
        $cat = Categoria::first();
        $oc = Ocorrencia::create([
            'protocolo' => 'KON-TEST00001',
            'usuario_id' => $this->admin->id,
            'categoria_id' => $cat->id,
            'bairro_id' => 1,
            'descricao' => 'Teste de workflow de ocorrência',
            'prioridade' => 'media',
            'confianca' => 'media',
            'status' => 'pendente',
        ]);

        $ent = Entidade::with('servicos')->where('ativo', true)->first();

        // Validar
        $this->patch(route('admin.ocorrencias.validar', $oc), ['observacao' => 'ok'])->assertRedirect();
        $this->assertEquals('validada', $oc->fresh()->status);

        // Encaminhar
        $this->post(route('admin.ocorrencias.encaminhar.store', $oc), [
            'entidade_id' => $ent->id,
            'servico_id' => $ent->servicos->first()?->id,
            'observacao' => 'encaminhar',
        ])->assertRedirect();
        $this->assertEquals('encaminhada', $oc->fresh()->status);

        // Alterar estado
        $this->patch(route('admin.ocorrencias.estado', $oc), [
            'estado' => 'em_atendimento',
            'observacao' => 'em atendimento',
        ])->assertRedirect();
        $this->assertEquals('em_atendimento', $oc->fresh()->status);

        // Resolver
        $this->patch(route('admin.ocorrencias.estado', $oc), [
            'estado' => 'resolvida',
            'observacao' => 'resolvida',
        ])->assertRedirect();
        $this->assertEquals('resolvida', $oc->fresh()->status);
        $this->assertNotNull($oc->fresh()->resolvido_em);

        // Prioridade
        $this->patch(route('admin.ocorrencias.prioridade', $oc), ['prioridade' => 'critica'])->assertRedirect();
        $this->assertEquals('critica', $oc->fresh()->prioridade);
    }

    public function test_configuracoes_update(): void
    {
        $this->put(route('admin.configuracoes.update'), [
            'nome_sistema' => 'KONDA 2',
            'email_contacto' => 'contacto@konda.ao',
            'telefone_contacto' => '923000000',
            'endereco_sistema' => 'Luanda, Angola',
            'limite_anexo_mb' => '20',
            'paginacao_padrao' => '25',
            'prazo_critica_horas' => '12',
            'prazo_alta_horas' => '24',
            'prazo_media_horas' => '48',
            'prazo_baixa_horas' => '72',
        ])->assertRedirect();

        $this->assertDatabaseHas('configuracoes', ['chave' => 'nome_sistema', 'valor' => 'KONDA 2']);
        $this->assertDatabaseHas('configuracoes', ['chave' => 'prazo_critica_horas', 'valor' => '12']);
    }

    public function test_sino_de_notificacao_mostra_e_marca_como_lida(): void
    {
        $ocorrencia = Ocorrencia::first();

        Notificacao::create([
            'usuario_id' => $this->admin->id,
            'ocorrencia_id' => $ocorrencia->id,
            'titulo' => 'Teste — Nova ocorrência',
            'mensagem' => 'Ocorrência registada no sistema.',
            'link' => route('admin.ocorrencias.show', $ocorrencia),
        ]);

        Notificacao::create([
            'usuario_id' => $this->admin->id,
            'ocorrencia_id' => $ocorrencia->id,
            'titulo' => 'Teste 2 — Já lida',
            'mensagem' => 'Conteúdo da segunda notificação.',
            'link' => route('admin.ocorrencias.show', $ocorrencia),
            'lida_em' => now(),
        ]);

        $this->assertEquals(1, $this->admin->notificacoesNaoLidas()->count());

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Notificações');

        $this->get(route('admin.notificacoes.index'))->assertOk()->assertSee('Teste — Nova ocorrência');

        $naoLida = Notificacao::where('usuario_id', $this->admin->id)->whereNull('lida_em')->first();
        $this->assertNotNull($naoLida);

        $this->patch(route('admin.notificacoes.ler', $naoLida))
            ->assertRedirect(route('admin.ocorrencias.show', $ocorrencia));

        $this->assertNotNull($naoLida->fresh()->lida_em);
        $this->assertEquals(0, $this->admin->notificacoesNaoLidas()->count());
    }
}
