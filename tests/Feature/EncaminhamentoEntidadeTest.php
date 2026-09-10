<?php

namespace Tests\Feature;

use App\Models\Atribuicao;
use App\Models\Entidade;
use App\Models\Notificacao;
use App\Models\Ocorrencia;
use App\Models\Papel;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncaminhamentoEntidadeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operadorEntidade;
    private Entidade $entidade;
    private Entidade $outraEntidade;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@konda.ao')->first();

        $this->entidade = Entidade::where('nome', 'like', 'ELISAL%')->first() ?? Entidade::first();
        $this->outraEntidade = Entidade::where('id', '!=', $this->entidade->id)->first();

        $papel = Papel::where('nome', 'operador_entidade')->first();
        $this->operadorEntidade = User::create([
            'name' => 'Operador Entidade Teste',
            'email' => 'operador.entidade@konda.ao',
            'password' => 'password123',
            'papel_id' => $papel->id,
            'entidade_id' => $this->entidade->id,
            'estado' => 'ativo',
        ]);

        $this->actingAs($this->admin);
    }

    private function criarOcorrenciaValidada(): Ocorrencia
    {
        $categoria = \App\Models\Categoria::firstOrCreate(
            ['nome' => 'Categoria Teste'],
            ['descricao' => 'Teste', 'ativo' => true]
        );

        $bairro = \App\Models\Bairro::firstOrFail();

        $oc = Ocorrencia::create([
            'protocolo' => Ocorrencia::gerarProtocolo(),
            'usuario_id' => $this->admin->id,
            'categoria_id' => $categoria->id,
            'bairro_id' => $bairro->id,
            'descricao' => 'Ocorrência de teste para encaminhamento com descrição suficiente.',
            'prioridade' => 'media',
            'confianca' => 'media',
            'status' => 'validada',
        ]);

        $this->patch(route('admin.ocorrencias.validar', $oc))->assertRedirect();

        return $oc->fresh();
    }

    public function test_operador_entidade_so_ve_ocorrencias_da_sua_entidade(): void
    {
        $oc = $this->criarOcorrenciaValidada();

        $this->post(route('admin.ocorrencias.encaminhar.store', $oc), [
            'entidade_id' => $this->entidade->id,
            'observacao' => 'Encaminhamento para teste de isolamento.',
        ])->assertRedirect();

        $oc = $oc->fresh();
        $this->assertEquals($this->entidade->id, $oc->entidade_atual_id);
        $this->assertEquals('encaminhada', $oc->status);

        $this->actingAs($this->operadorEntidade);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Painel da Entidade');

        $this->get(route('admin.ocorrencias.index'))
            ->assertOk()
            ->assertSee($oc->protocolo);

        $this->actingAs($this->admin);

        $outra = Ocorrencia::create([
            'protocolo' => Ocorrencia::gerarProtocolo(),
            'usuario_id' => $this->admin->id,
            'categoria_id' => $oc->categoria_id,
            'bairro_id' => $oc->bairro_id,
            'descricao' => 'Ocorrência de outra entidade para teste de isolamento.',
            'prioridade' => 'media',
            'confianca' => 'media',
            'status' => 'validada',
        ]);

        $this->post(route('admin.ocorrencias.encaminhar.store', $outra), [
            'entidade_id' => $this->outraEntidade->id,
        ])->assertRedirect();

        $this->actingAs($this->operadorEntidade);
        session()->flush();

        $resp = $this->get(route('admin.ocorrencias.index'));
        $resp->assertOk();
        $resp->assertSee($oc->protocolo)
            ->assertDontSee($outra->protocolo);

        $this->get(route('admin.ocorrencias.show', $oc))->assertOk();

        $this->get(route('admin.ocorrencias.show', $outra))->assertForbidden();
    }

    public function test_fluxo_aceitar_resolver_e_atualizar(): void
    {
        $oc = $this->criarOcorrenciaValidada();
        $this->post(route('admin.ocorrencias.encaminhar.store', $oc), [
            'entidade_id' => $this->entidade->id,
            'observacao' => 'Primeiro encaminhamento.',
        ])->assertRedirect();

        $oc = $oc->fresh();
        $atribuicao = $oc->atribuicoes()->latest('id')->first();
        $this->assertEquals('encaminhada', $atribuicao->status_atribuicao);
        $this->assertTrue($oc->entidade_atual_id === $this->entidade->id);

        $this->actingAs($this->operadorEntidade);

        $this->assertDatabaseHas('notificacoes', [
            'usuario_id' => $this->operadorEntidade->id,
            'ocorrencia_id' => $oc->id,
            'titulo' => "Nova ocorrência para {$this->entidade->nome}",
        ]);

        $this->post(route('admin.ocorrencias.aceitar', $oc), [
            'observacao' => 'Entidade aceitou o atendimento.',
        ])->assertRedirect();

        $oc = $oc->fresh();
        $atribuicao = $oc->atribuicoes()->latest('id')->first()->fresh();
        $this->assertEquals('em_atendimento', $oc->status);
        $this->assertEquals('em_atendimento', $atribuicao->status_atribuicao);
        $this->assertNotNull($atribuicao->aceito_em);

        $this->post(route('admin.ocorrencias.atualizacoes', $oc), [
            'descricao' => 'Equipa no local a proceder à recolha.',
        ])->assertRedirect();

        $this->assertDatabaseHas('ocorrencia_historico', [
            'ocorrencia_id' => $oc->id,
            'observacao' => 'Equipa no local a proceder à recolha.',
        ]);

        $this->post(route('admin.ocorrencias.resolver', $oc), [
            'descricao_resolucao' => 'Recolha concluída e local limpo.',
        ])->assertRedirect();

        $oc = $oc->fresh();
        $atribuicao = $oc->atribuicoes()->latest('id')->first()->fresh();
        $this->assertEquals('resolvida', $oc->status);
        $this->assertEquals('concluida', $atribuicao->status_atribuicao);
        $this->assertNotNull($atribuicao->concluido_em);
        $this->assertNotNull($oc->resolvido_em);
    }

    public function test_operador_entidade_pode_encaminhar(): void
    {
        $oc = $this->criarOcorrenciaValidada();

        $this->actingAs($this->operadorEntidade);

        $this->get(route('admin.ocorrencias.encaminhar', $oc))->assertOk();
        $this->post(route('admin.ocorrencias.encaminhar.store', $oc), [
            'entidade_id' => $this->outraEntidade->id,
        ])->assertRedirect();

        $this->assertEquals('encaminhada', $oc->fresh()->status);
    }

    public function test_aceitar_so_permitido_na_propria_entidade(): void
    {
        $oc = $this->criarOcorrenciaValidada();
        $this->post(route('admin.ocorrencias.encaminhar.store', $oc), [
            'entidade_id' => $this->outraEntidade->id,
        ])->assertRedirect();

        $this->actingAs($this->operadorEntidade);

        $this->assertNotEquals($this->entidade->id, $oc->fresh()->entidade_atual_id);

        $this->get(route('admin.ocorrencias.show', $oc))->assertForbidden();
        $this->post(route('admin.ocorrencias.aceitar', $oc))->assertForbidden();
        $this->post(route('admin.ocorrencias.resolver', $oc), [
            'descricao_resolucao' => 'Não deveria ser permitido.',
        ])->assertForbidden();
    }
}