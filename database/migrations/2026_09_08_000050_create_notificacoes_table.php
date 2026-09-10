<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ocorrencia_id')->nullable()->constrained('ocorrencias')->nullOnDelete();
            $table->string('titulo');
            $table->text('mensagem');
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'lida_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
