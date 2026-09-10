<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ocorrencias', function (Blueprint $table) {
            $table->foreignId('entidade_atual_id')
                ->nullable()
                ->after('status')
                ->constrained('entidades')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ocorrencias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entidade_atual_id');
        });
    }
};