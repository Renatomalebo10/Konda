<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('confirmacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ocorrencia_id')->constrained('ocorrencias')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('tipo', ['confirmar', 'rejeitar', 'complementar'])->default('confirmar');
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->unique(['ocorrencia_id', 'usuario_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('confirmacoes');
    }
};
