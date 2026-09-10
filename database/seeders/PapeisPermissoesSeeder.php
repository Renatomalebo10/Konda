<?php

namespace Database\Seeders;

use App\Models\Papel;
use App\Models\Permissao;
use Illuminate\Database\Seeder;

class PapeisPermissoesSeeder extends Seeder
{
    public function run(): void
    {
        $permissoes = [
            'visualizar_dashboard' => 'Visualizar o dashboard',
            'visualizar_mapa' => 'Visualizar o mapa de ocorrências',
            'visualizar_ocorrencias' => 'Visualizar ocorrências',
            'gestao_ocorrencias' => 'Gerir ocorrências',
            'validar_ocorrencias' => 'Validar ocorrências',
            'encaminhar_ocorrencias' => 'Encaminhar ocorrências',
            'atender_ocorrencias' => 'Atender e resolver ocorrências da própria entidade',
            'gestao_categorias' => 'Gerir categorias',
            'gestao_usuarios' => 'Gerir usuários',
            'gestao_entidades' => 'Gerir entidades e serviços',
            'gestao_localizacoes' => 'Gerir localizações (províncias, municípios, bairros)',
            'visualizar_relatorios' => 'Visualizar relatórios',
            'visualizar_auditoria' => 'Visualizar auditoria',
            'gestao_configuracoes' => 'Gerir configurações do sistema',
        ];

        foreach ($permissoes as $nome => $descricao) {
            Permissao::updateOrCreate(['nome' => $nome], ['descricao' => $descricao]);
        }

        $tabelaPermissoes = [
            'administrador' => collect($permissoes)->keys()->all(),
            'operador_entidade' => [
                'visualizar_dashboard', 'visualizar_mapa', 'visualizar_ocorrencias',
                'validar_ocorrencias', 'encaminhar_ocorrencias',
                'atender_ocorrencias', 'visualizar_relatorios',
            ],
        ];

        $descricoes = [
            'administrador' => 'Acesso total ao sistema e gestão de permissões.',
            'operador_entidade' => 'Operador do sistema e de uma entidade: valida, encaminha, atende, resolve ocorrências e vê relatórios.',
        ];

        foreach ($tabelaPermissoes as $nome => $permissoesDoPapel) {
            $papel = Papel::updateOrCreate(
                ['nome' => $nome],
                ['descricao' => $descricoes[$nome]]
            );

            $ids = Permissao::whereIn('nome', $permissoesDoPapel)->pluck('id');
            $papel->permissoes()->sync($ids);
        }
    }
}
