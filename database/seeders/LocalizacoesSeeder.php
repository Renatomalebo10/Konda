<?php

namespace Database\Seeders;

use App\Models\Bairro;
use App\Models\Municipio;
use App\Models\Provincia;
use Illuminate\Database\Seeder;

class LocalizacoesSeeder extends Seeder
{
    public function run(): void
    {
        $luanda = Provincia::updateOrCreate(['nome' => 'Luanda'], ['codigo' => 'LU']);

        $municipios = [
            'Luanda' => [
                'Ingombota', 'Maianga', 'Kilamba Kiaxi', 'Rangel', 'Samba', 'Sambizanga', 'Neves Bendinha'
            ],
            'Cazenga' => [
                'Kima Kieza', 'Cazenga Popular', 'Hoji Ya Henda', 'Tala Hady', '11 de Novembro'
            ],
            'Viana' => [
                'Viana', 'Calumbo', 'Zango', 'Baía', 'Kikuxi', 'Vila Flôr', 'Aeroporto'
            ],
            'Belas' => [
                'Benfica', 'Ramiros', 'Lar do Patriota', 'Camama', 'Quenguela', 'Golfe', 'Boa Fé'
            ],
            'Cacuaco' => [
                'Cacuaco', 'Kikolo', 'Panguila', 'Mulenvos', 'Funda'
            ],
            'Talatona' => [
                'Golfe 2', 'Nova Vida', 'Benfica', 'Futungo', 'Ramiros', 'Bairro Azul'
            ],
        ];

        foreach ($municipios as $nome => $bairros) {
            $municipio = Municipio::updateOrCreate(
                ['provincia_id' => $luanda->id, 'nome' => $nome],
                ['provincia_id' => $luanda->id]
            );

            foreach ($bairros as $bairro) {
                Bairro::firstOrCreate(
                    ['municipio_id' => $municipio->id, 'nome' => $bairro],
                    ['municipio_id' => $municipio->id]
                );
            }
        }

        Provincia::firstOrCreate(['nome' => 'Benguela']);
        Provincia::firstOrCreate(['nome' => 'Huambo']);
        Provincia::firstOrCreate(['nome' => 'Huíla']);
        Provincia::firstOrCreate(['nome' => 'Malanje']);
        Provincia::firstOrCreate(['nome' => 'Cabinda']);
        Provincia::firstOrCreate(['nome' => 'Kwanza Sul']);
        Provincia::firstOrCreate(['nome' => 'Kwanza Norte']);
        Provincia::firstOrCreate(['nome' => 'Uíge']);
        Provincia::firstOrCreate(['nome' => 'Zaire']);
        Provincia::firstOrCreate(['nome' => 'Luanda Sul']);
    }
}
