<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atribuicoes', function (Blueprint $table) {
            $table->enum('status_atribuicao', ['encaminhada', 'em_atendimento', 'concluida'])
                ->default('encaminhada')
                ->after('observacao');
            $table->timestamp('aceito_em')->nullable()->after('atribuido_em');
        });
    }

    public function down(): void
    {
        Schema::table('atribuicoes', function (Blueprint $table) {
            $table->dropColumn(['status_atribuicao', 'aceito_em']);
        });
    }
};