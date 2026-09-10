<?php

namespace Database\Factories;

use App\Models\Bairro;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OcorrenciaFactory extends Factory
{
    protected $model = \App\Models\Ocorrencia::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement([
            'pendente', 'em_analise', 'validada', 'encaminhada',
            'em_atendimento', 'resolvida', 'rejeitada', 'cancelada'
        ]);

        $diasAtras = $this->faker->numberBetween(0, 180);
        $criadoEm = now()->subDays($diasAtras)->subHours($this->faker->numberBetween(0, 23));

        $lat = $this->faker->latitude(-8.75, -8.95);
        $lng = $this->faker->longitude(13.15, 13.35);

        return [
            'protocolo' => 'KON-' . $criadoEm->format('Ymd') . '-' . str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'usuario_id' => User::whereNotNull('papel_id')->inRandomOrder()->first()?->id ?? User::factory(),
            'categoria_id' => Categoria::inRandomOrder()->first()?->id ?? Categoria::factory(),
            'bairro_id' => Bairro::inRandomOrder()->first()?->id,
            'descricao' => $this->faker->paragraph(3),
            'endereco' => $this->faker->streetAddress(),
            'latitude' => $lat,
            'longitude' => $lng,
            'prioridade' => $this->faker->randomElement(['critica', 'alta', 'media', 'baixa']),
            'confianca' => $this->faker->randomElement(['baixa', 'media', 'alta', 'confirmada']),
            'status' => $status,
            'validado_em' => in_array($status, ['validada', 'encaminhada', 'em_atendimento', 'resolvida'])
                ? $criadoEm->copy()->addHours($this->faker->numberBetween(1, 48))
                : null,
            'resolvido_em' => $status === 'resolvida'
                ? $criadoEm->copy()->addDays($this->faker->numberBetween(1, 30))
                : null,
            'created_at' => $criadoEm,
            'updated_at' => $criadoEm->copy()->addHours($this->faker->numberBetween(1, 72)),
        ];
    }
}
