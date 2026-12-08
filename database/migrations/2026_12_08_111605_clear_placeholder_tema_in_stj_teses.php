<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cargas antigas gravaram "-" no lugar da questão submetida de algumas relevâncias (ex.: Tema 1476);
     * a questão ausente é gravada como texto vazio, como no snapshot da API do STJ.
     */
    public function up(): void
    {
        if (! Schema::hasTable('stj_teses')) {
            return;
        }

        DB::table('stj_teses')->whereIn(DB::raw('TRIM(tema)'), ['-', '–', '—'])->update(['tema' => '']);
    }

    public function down(): void
    {
        //
    }
};
