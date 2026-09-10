<?php

namespace Database\Factories;

use App\Models\Papel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = \App\Models\User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => '+244 9' . fake()->numerify('#######'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'papel_id' => Papel::inRandomOrder()->first()?->id,
            'estado' => 'ativo',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function comPapel(string $papelNome): static
    {
        return $this->state(fn (array $attributes) => [
            'papel_id' => Papel::where('nome', $papelNome)->first()?->id,
        ]);
    }
}
