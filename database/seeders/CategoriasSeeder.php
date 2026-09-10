<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriasSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nome' => 'Incêndio', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Inundação / alagamento', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Desabamento / estrutura em risco', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Acidente de viação com feridos', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Resgate / pessoa em perigo', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Lixo não recolhido / acumulado', 'prioridade_padrao' => 'baixa'],
            ['nome' => 'Esgoto entupido / a céu aberto', 'prioridade_padrao' => 'alta'],
            ['nome' => 'Água parada', 'prioridade_padrao' => 'alta'],
            ['nome' => 'Poluição de rio ou canal', 'prioridade_padrao' => 'media'],
            ['nome' => 'Roubo / assalto ou furto em curso', 'prioridade_padrao' => 'critica'],
            ['nome' => 'Vandalismo / danos à via pública', 'prioridade_padrao' => 'media'],
            ['nome' => 'Abandono de animal na via', 'prioridade_padrao' => 'media'],
            ['nome' => 'Outros', 'prioridade_padrao' => 'media'],
        ];

        foreach ($categorias as $cat) {
            Categoria::updateOrCreate(
                ['nome' => $cat['nome']],
                [
                    'icone' => null,
                    'prioridade_padrao' => $cat['prioridade_padrao'],
                    'descricao' => 'Ocorrências relacionadas com ' . $cat['nome'],
                    'ativo' => true,
                ]
            );
        }
    }
}
