<?php

namespace Database\Seeders;

use App\Models\Atribuicao;
use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\Entidade;
use App\Models\Ocorrencia;
use App\Models\OcorrenciaHistorico;
use App\Models\Papel;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PapeisPermissoesSeeder::class,
            LocalizacoesSeeder::class,
            CategoriasSeeder::class,
            EntidadesSeeder::class,
        ]);

        $this->seedUsuarios();
        $this->seedOcorrencias();
    }

    private function seedUsuarios(): void
    {
        $adminRole = Papel::where('nome', 'administrador')->first();
        $operadorEntidadeRole = Papel::where('nome', 'operador_entidade')->first();

        User::updateOrCreate(
            ['email' => 'admin@konda.ao'],
            [
                'name' => 'Administrador KONDA',
                'telefone' => '+244 923 000 000',
                'password' => Hash::make('admin123'),
                'papel_id' => $adminRole->id,
                'estado' => 'ativo',
            ]
        );

        User::updateOrCreate(
            ['email' => 'ministro@konda.ao'],
            [
                'name' => 'Ministro de Luanda',
                'telefone' => '+244 923 000 099',
                'password' => Hash::make('ministro123'),
                'papel_id' => $adminRole->id,
                'estado' => 'ativo',
            ]
        );

        $usuarios = [
            ['name' => 'João Manuel', 'email' => 'joao@konda.ao', 'papel' => $adminRole],
            ['name' => 'Maria Silva', 'email' => 'maria@konda.ao', 'papel' => $adminRole],
            ['name' => 'Pedro Santos', 'email' => 'pedro@konda.ao', 'papel' => $operadorEntidadeRole],
            ['name' => 'Ana Costa', 'email' => 'ana@konda.ao', 'papel' => $operadorEntidadeRole],
            ['name' => 'Carlos Ferreira', 'email' => 'carlos@konda.ao', 'papel' => $operadorEntidadeRole],
        ];

        foreach ($usuarios as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'telefone' => '+244 9' . random_int(20000000, 99999999),
                    'password' => Hash::make('password'),
                    'papel_id' => $u['papel']->id,
                    'estado' => 'ativo',
                ]
            );
        }

        $operadoresEntidade = [
            [
                'name' => 'Fátima Rodrigues',
                'email' => 'operador.elisal@konda.ao',
                'password' => 'elisal123',
                'entidade' => Entidade::where('nome', 'like', 'ELISAL%')->first(),
            ],
            [
                'name' => 'Domingos Manuel',
                'email' => 'operador.bombeiros@konda.ao',
                'password' => 'bombeiros123',
                'entidade' => Entidade::where('nome', 'like', '%Proteção Civil%')->first(),
            ],
            [
                'name' => 'João Baptista',
                'email' => 'operador.policia@konda.ao',
                'password' => 'policia123',
                'entidade' => Entidade::where('nome', 'like', 'Polícia%')->first(),
            ],
        ];

        foreach ($operadoresEntidade as $u) {
            if (! $u['entidade']) {
                continue;
            }

            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'telefone' => '+244 9' . random_int(20000000, 99999999),
                    'password' => Hash::make($u['password']),
                    'papel_id' => $operadorEntidadeRole->id,
                    'entidade_id' => $u['entidade']->id,
                    'estado' => 'ativo',
                ]
            );
        }

        $operadorAntigo = Papel::where('nome', 'operador')->first();
        if ($operadorAntigo) {
            User::where('papel_id', $operadorAntigo->id)
                ->update(['papel_id' => $operadorEntidadeRole->id]);
        }

        $supervisorAntigo = Papel::where('nome', 'supervisor')->first();
        if ($supervisorAntigo) {
            User::where('papel_id', $supervisorAntigo->id)
                ->update(['papel_id' => $operadorEntidadeRole->id]);
        }

        $superAdminAntigo = Papel::where('nome', 'super_administrador')->first();
        if ($superAdminAntigo) {
            User::where('papel_id', $superAdminAntigo->id)
                ->update(['papel_id' => $adminRole->id]);
        }

        Papel::whereIn('nome', ['operador', 'supervisor', 'super_administrador'])->delete();
    }

    private function seedOcorrencias(): void
    {
        $operadores = User::whereHas('papel', fn ($q) => $q->whereIn('nome', ['administrador', 'operador_entidade']))->get();

        if ($operadores->isEmpty()) {
            return;
        }

        $categorias = Categoria::all()->keyBy('nome');
        $bairros = Bairro::all()->keyBy('nome');

        $definicoes = [
            [
                'categoria' => 'Lixo não recolhido / acumulado',
                'bairro' => 'Hoji Ya Henda',
                'endereco' => 'Rua da Feira, próximo ao mercado',
                'descricao' => 'Montes de lixo acumulados há várias semanas junto ao mercado, atraindo moscas e mau cheiro. Necessário recolha urgente.',
                'lat' => -8.8123, 'lng' => 13.3062,
                'prioridade' => 'alta', 'status' => 'em_atendimento', 'confianca' => 'confirmada',
                'dias' => 5,
            ],
            [
                'categoria' => 'Esgoto entupido / a céu aberto',
                'bairro' => 'Cazenga Popular',
                'endereco' => 'Rua da Independência, cruzamento com a Avenida',
                'descricao' => 'Esgoto entupido com dejetos a escorrer na via pública, mau cheiro intenso e risco de contaminação.',
                'lat' => -8.8288, 'lng' => 13.2894,
                'prioridade' => 'critica', 'status' => 'em_analise', 'confianca' => 'confirmada',
                'dias' => 2,
            ],
            [
                'categoria' => 'Vandalismo / danos à via pública',
                'bairro' => 'Ingombota',
                'endereco' => 'Avenida 4 de Fevereiro',
                'descricao' => 'Postes de iluminação com lâmpadas fundidas ao longo da marginal, deixando a zona escura e insegura à noite.',
                'lat' => -8.8211, 'lng' => 13.2344,
                'prioridade' => 'media', 'status' => 'validada', 'confianca' => 'media',
                'dias' => 9,
            ],
            [
                'categoria' => 'Outros',
                'bairro' => 'Maianga',
                'endereco' => 'Rua de Benguela, entre as paragens',
                'descricao' => 'Falta de abastecimento de água há quatro dias sem aviso prévio, afetando várias famílias.',
                'lat' => -8.8375, 'lng' => 13.2291,
                'prioridade' => 'alta', 'status' => 'validada', 'confianca' => 'alta',
                'dias' => 4,
            ],
            [
                'categoria' => 'Outros',
                'bairro' => 'Viana',
                'endereco' => 'Estrada Nacional 230, troço junto ao pólo industrial',
                'descricao' => 'Buraco de grandes dimensões no meio da via, causando danos a viaturas e situação de perigo para motociclistas.',
                'lat' => -8.9033, 'lng' => 13.3752,
                'prioridade' => 'media', 'status' => 'em_atendimento', 'confianca' => 'alta',
                'dias' => 6,
            ],
            [
                'categoria' => 'Abandono de animal na via',
                'bairro' => 'Kilamba Kiaxi',
                'endereco' => 'Rua do Comércio, Vila Alice',
                'descricao' => 'Cães abandonados a circular pela zona, alguns em mau estado de saúde. Risco para moradores e crianças.',
                'lat' => -8.8685, 'lng' => 13.2359,
                'prioridade' => 'baixa', 'status' => 'pendente', 'confianca' => 'baixa',
                'dias' => 1,
            ],
            [
                'categoria' => 'Inundação / alagamento',
                'bairro' => 'Sambizanga',
                'endereco' => 'Baixa do Sambizanga, junto à linha de água',
                'descricao' => 'Ruas alagadas após as últimas chuvas, com residências inundadas e dificuldade de circulação.',
                'lat' => -8.8266, 'lng' => 13.2621,
                'prioridade' => 'critica', 'status' => 'encaminhada', 'confianca' => 'confirmada',
                'dias' => 3,
            ],
            [
                'categoria' => 'Incêndio',
                'bairro' => 'Rangel',
                'endereco' => 'Rua dos Missionários',
                'descricao' => 'Fogo com origem num mercado improvisado, propagando-se rapidamente devido aos materiais inflamáveis.',
                'lat' => -8.8241, 'lng' => 13.2514,
                'prioridade' => 'critica', 'status' => 'em_atendimento', 'confianca' => 'confirmada',
                'dias' => 1,
            ],
            [
                'categoria' => 'Roubo / assalto ou furto em curso',
                'bairro' => 'Neves Bendinha',
                'endereco' => 'Rua do Bate-Bate',
                'descricao' => 'Focos de criminalidade no período noturno, com assaltos a peões na rua. Pedido de patrulhamento.',
                'lat' => -8.8262, 'lng' => 13.2558,
                'prioridade' => 'alta', 'status' => 'encaminhada', 'confianca' => 'media',
                'dias' => 7,
            ],
            [
                'categoria' => 'Outros',
                'bairro' => 'Benfica',
                'endereco' => 'Rua de Cabinda, quarteirão 12',
                'descricao' => 'Quedas de tensão frequentes e apagões prolongados que danificam eletrodomésticos no bairro.',
                'lat' => -8.9820, 'lng' => 13.1247,
                'prioridade' => 'media', 'status' => 'em_analise', 'confianca' => 'media',
                'dias' => 8,
            ],
        ];

        foreach ($definicoes as $d) {
            $criadoEm = now()->subDays($d['dias'])->subHours(rand(1, 12));

            $oc = Ocorrencia::create([
                'protocolo' => 'KON-' . $criadoEm->format('Ymd') . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
                'usuario_id' => $operadores->random()->id,
                'categoria_id' => $categorias[$d['categoria']]->id,
                'bairro_id' => $bairros[$d['bairro']]->id,
                'descricao' => $d['descricao'],
                'endereco' => $d['endereco'],
                'latitude' => $d['lat'],
                'longitude' => $d['lng'],
                'prioridade' => $d['prioridade'],
                'confianca' => $d['confianca'],
                'status' => $d['status'],
                'created_at' => $criadoEm,
                'updated_at' => $criadoEm->copy()->addHours(rand(1, 24)),
            ]);

            $seq = ['pendente', 'em_analise', 'validada', 'encaminhada', 'em_atendimento', 'resolvida'];
            $idx = array_search($d['status'], $seq);

            if ($idx === false) {
                OcorrenciaHistorico::create([
                    'ocorrencia_id' => $oc->id,
                    'usuario_id' => $oc->usuario_id,
                    'estado_anterior' => null,
                    'estado_novo' => $d['status'],
                    'created_at' => $criadoEm,
                ]);
                continue;
            }

            for ($i = 0; $i <= $idx; $i++) {
                OcorrenciaHistorico::create([
                    'ocorrencia_id' => $oc->id,
                    'usuario_id' => $oc->usuario_id,
                    'estado_anterior' => $i > 0 ? $seq[$i - 1] : null,
                    'estado_novo' => $seq[$i],
                    'observacao' => $seq[$i] === 'validada' ? 'Ocorrência confirmada através das informações.' : null,
                    'created_at' => $criadoEm->copy()->addHours($i + 1),
                ]);
            }

            if (in_array($d['status'], ['encaminhada', 'em_atendimento', 'resolvida'])) {
                $entidade = Entidade::inRandomOrder()->first();
                $servico = $entidade ? Servico::where('entidade_id', $entidade->id)->inRandomOrder()->first() : null;
                $atribuidoEm = $criadoEm->copy()->addDays(rand(1, 3));

                $atribuicao = Atribuicao::create([
                    'ocorrencia_id' => $oc->id,
                    'entidade_id' => $entidade?->id,
                    'servico_id' => $servico?->id,
                    'operador_id' => $oc->usuario_id,
                    'observacao' => 'Ocorrência encaminhada para atendimento.',
                    'atribuido_em' => $atribuidoEm,
                    'concluido_em' => $d['status'] === 'resolvida' ? $atribuidoEm->copy()->addDays(rand(1, 4)) : null,
                ]);

                $oc->update(['entidade_atual_id' => $entidade?->id]);

                if ($d['status'] === 'em_atendimento') {
                    $atribuicao->update(['status_atribuicao' => 'em_atendimento', 'aceito_em' => $atribuidoEm->copy()->addHours(rand(1, 12))]);
                } elseif ($d['status'] === 'resolvida') {
                    $atribuicao->update([
                        'status_atribuicao' => 'concluida',
                        'aceito_em' => $atribuidoEm->copy()->addHours(rand(1, 12)),
                    ]);
                }
            }
        }
    }
}
