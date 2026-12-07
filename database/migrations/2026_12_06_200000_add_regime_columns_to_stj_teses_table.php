<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Novo regime da relevância (EC 125/2022, Lei 15.484/2026, ER 55/2026 do STJ):
     * temas de relevância e repetitivos compartilham a numeração, mas precisam ser distinguidos.
     */
    public function up(): void
    {
        // Tabela legada: não existe em SQLite (testes) nem em bases novas.
        if (! Schema::hasTable('stj_teses') || Schema::hasColumn('stj_teses', 'regime')) {
            return;
        }

        Schema::table('stj_teses', function (Blueprint $table) {
            // 'repetitivo' | 'relevancia' (códigos T e E do portal de precedentes do STJ)
            $table->string('regime', 20)->default('repetitivo')->after('numero');
            // Só para relevância: 'positiva' (relevância reconhecida) | 'negativa' (relevância rejeitada)
            $table->string('natureza_tese', 20)->nullable()->after('regime');
            // Rito sumário: relevância reconhecida com reafirmação de jurisprudência
            $table->boolean('reafirmacao_jurisprudencia')->default(false)->after('natureza_tese');
            $table->date('data_situacao')->nullable()->after('situacao');
            // Tema repetitivo cancelado e convertido em tema de relevância (ex.: 1452 -> 1494) e vice-versa
            $table->unsignedInteger('tema_sucessor')->nullable()->after('data_situacao');
            $table->unsignedInteger('tema_antecessor')->nullable()->after('tema_sucessor');

            $table->index('regime');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('stj_teses', 'regime')) {
            return;
        }

        Schema::table('stj_teses', function (Blueprint $table) {
            $table->dropIndex(['regime']);
            $table->dropColumn([
                'regime',
                'natureza_tese',
                'reafirmacao_jurisprudencia',
                'data_situacao',
                'tema_sucessor',
                'tema_antecessor',
            ]);
        });
    }
};
