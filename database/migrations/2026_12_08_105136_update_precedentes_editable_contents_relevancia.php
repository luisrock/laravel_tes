<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Atualiza o bloco da home e o guia /precedentes-vinculantes-cpc com o art. 927, III-A, do CPC
     * (regime da relevância, Lei 15.484/2026). O HTML fica versionado em database/data/editable_contents.
     *
     * Só altera linhas existentes; em base vazia (testes) não faz nada.
     */
    public function up(): void
    {
        $this->apply([
            'precedentes-home' => [
                'title' => 'Precedentes obrigatórios no CPC (art. 927)',
                'meta_description' => 'Os 6 incisos do art. 927 do CPC: controle concentrado, súmulas vinculantes, casos repetitivos, temas de relevância do STJ, súmulas do STF e do STJ e orientação do plenário.',
                'file' => 'precedentes-home.html',
            ],
            'precedentes-vinculantes-cpc' => [
                'title' => 'Precedentes obrigatórios no CPC: guia do art. 927',
                'meta_description' => 'Guia do art. 927 do CPC: o que são precedentes obrigatórios, repetitivos e temas de relevância no STJ (Lei 15.484/2026), distinção, superação e consequências práticas.',
                'file' => 'precedentes-vinculantes-cpc.html',
            ],
        ]);
    }

    public function down(): void
    {
        $this->apply([
            'precedentes-home' => [
                'title' => '⚖️ Precedentes Vinculantes no CPC/2015',
                'meta_description' => 'Conheça os 5 tipos de precedentes vinculantes do CPC/2015 (Art. 927): controle concentrado, súmulas vinculantes, recursos repetitivos, súmulas STF/STJ e orientação do tribunal.',
                'file' => 'precedentes-home.2025-11.html',
            ],
            'precedentes-vinculantes-cpc' => [
                'title' => 'Precedentes Vinculantes no Código de Processo Civil',
                'meta_description' => 'Entenda o que são precedentes vinculantes no CPC/2015 (Art. 927): súmulas vinculantes, repercussão geral, recursos repetitivos e suas consequências práticas.',
                'file' => 'precedentes-vinculantes-cpc.2025-11.html',
            ],
        ]);
    }

    /**
     * @param  array<string, array{title: string, meta_description: string, file: string}>  $contents
     */
    private function apply(array $contents): void
    {
        foreach ($contents as $slug => $content) {
            DB::table('editable_contents')->where('slug', $slug)->update([
                'title' => $content['title'],
                'meta_description' => $content['meta_description'],
                'content' => file_get_contents(database_path('data/editable_contents/'.$content['file'])),
                'updated_at' => now(),
            ]);
        }
    }
};
