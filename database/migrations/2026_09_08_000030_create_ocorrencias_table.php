<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocorrencias', function (Blueprint $table) {
            $table->id();
            $table->string('protocolo', 30)->unique();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->foreignId('bairro_id')->nullable()->constrained('bairros')->nullOnDelete();
            $table->text('descricao');
            $table->string('endereco')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('prioridade', ['critica', 'alta', 'media', 'baixa'])->default('media');
            $table->enum('confianca', ['baixa', 'media', 'alta', 'confirmada'])->default('media');
            $table->enum('status', [
                'pendente', 'em_analise', 'validada', 'encaminhada',
                'em_atendimento', 'resolvida', 'rejeitada', 'cancelada'
            ])->default('pendente');
            $table->timestamp('validado_em')->nullable();
            $table->timestamp('resolvido_em')->nullable();
            $table->timestamps();

            $table->index(['status', 'prioridade']);
            $table->index(['bairro_id', 'categoria_id']);
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocorrencias');
    }
};
