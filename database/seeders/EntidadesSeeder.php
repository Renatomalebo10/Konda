<?php

namespace Database\Seeders;

use App\Models\Entidade;
use App\Models\Servico;
use Illuminate\Database\Seeder;

class EntidadesSeeder extends Seeder
{
    public function run(): void
    {
        $entidades = [
            [
                'nome' => 'Serviço de Proteção Civil e Bombeiros',
                'tipo' => 'publica',
                'telefone' => '+244 923 000 002',
                'email' => 'bombeiros@konda.ao',
                'endereco' => 'Av. 4 de Fevereiro, Luanda',
                'latitude' => -8.806440,
                'longitude' => 13.227420,
                'servicos' => [
                    ['nome' => 'Combate a incêndios', 'telefone' => '+244 115'],
                    ['nome' => 'Resgate e salvamento', 'telefone' => '+244 115'],
                ],
            ],
            [
                'nome' => 'ELISAL - Empresa de Limpeza e Saneamento de Luanda',
                'tipo' => 'publica',
                'telefone' => '+244 923 000 005',
                'email' => 'elisal@konda.ao',
                'endereco' => 'Rua do Saneamento, Luanda',
                'latitude' => -8.828902,
                'longitude' => 13.239401,
                'servicos' => [
                    ['nome' => 'Recolha de lixo', 'telefone' => '+244 118'],
                    ['nome' => 'Limpeza de vias', 'telefone' => '+244 118'],
                ],
            ],
            [
                'nome' => 'Polícia Nacional de Angola',
                'tipo' => 'publica',
                'telefone' => '+244 923 000 006',
                'email' => 'policia@konda.ao',
                'endereco' => 'Rua Rainha Jinga, Luanda',
                'latitude' => -8.823405,
                'longitude' => 13.233202,
                'servicos' => [
                    ['nome' => 'Emergência 110', 'telefone' => '+244 110'],
                    ['nome' => 'Trânsito (BTR)', 'telefone' => '+244 112'],
                ],
            ],
        ];

        foreach ($entidades as $entidade) {
            $servicos = $entidade['servicos'];
            unset($entidade['servicos']);

            $ent = Entidade::updateOrCreate(['nome' => $entidade['nome']], $entidade);

            foreach ($servicos as $servico) {
                Servico::firstOrCreate(
                    ['entidade_id' => $ent->id, 'nome' => $servico['nome']],
                    ['telefone' => $servico['telefone'], 'descricao' => 'Serviço de ' . $servico['nome'], 'ativo' => true]
                );
            }
        }
    }
}
