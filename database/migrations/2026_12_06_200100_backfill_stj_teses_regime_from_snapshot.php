<?php

use App\Services\SearchCacheManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preenche regime/natureza/rito/vínculos a partir do snapshot da API do portal de precedentes
     * do STJ (06/12/2026) e insere os temas de relevância que o CSV antigo não traz (1479+).
     *
     * Só roda sobre uma base já populada (produção/local); em base vazia (testes) não faz nada.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('stj_teses', 'regime') || ! DB::table('stj_teses')->exists()) {
            return;
        }

        $snapshot = json_decode(
            file_get_contents(database_path('data/stj_precedentes_2026_12_06.json')),
            true,
            flags: JSON_THROW_ON_ERROR
        );
        $atualizadaEm = '06/12/2026';

        DB::transaction(function () use ($snapshot, $atualizadaEm) {
            foreach ($snapshot['registros'] as $registro) {
                $regime = [
                    'regime' => $registro['regime'],
                    'natureza_tese' => $registro['natureza_tese'],
                    'reafirmacao_jurisprudencia' => $registro['reafirmacao_jurisprudencia'],
                    'data_situacao' => $registro['data_situacao'],
                    'tema_sucessor' => $registro['tema_sucessor'],
                    'tema_antecessor' => $registro['tema_antecessor'],
                ];

                $existente = DB::table('stj_teses')->where('numero', $registro['numero'])->first();

                if ($registro['regime'] !== 'relevancia') {
                    // Repetitivos: conteúdo segue a cargo do updater do sendyweb; aqui só o regime.
                    if ($existente) {
                        DB::table('stj_teses')->where('id', $existente->id)->update($regime);
                    }

                    continue;
                }

                if (! $existente) {
                    DB::table('stj_teses')->insert($regime + [
                        'numero' => $registro['numero'],
                        'orgao' => $registro['orgao'],
                        'tema' => $registro['tema'],
                        'tese_texto' => $registro['tese_texto'],
                        'ramos' => $registro['ramos'],
                        'situacao' => $registro['situacao'],
                        'atualizadaEm' => $atualizadaEm,
                    ]);

                    continue;
                }

                // Relevâncias já existentes: o CSV antigo não as atualiza mais, então a situação vem do
                // snapshot. Textos só preenchem lacunas, para não sobrescrever texto inserido à mão.
                $conteudo = [
                    'situacao' => $registro['situacao'],
                    'orgao' => $registro['orgao'],
                    'atualizadaEm' => $atualizadaEm,
                ];
                if (blank($existente->tema) && filled($registro['tema'])) {
                    $conteudo['tema'] = $registro['tema'];
                }
                if (blank($existente->tese_texto) && filled($registro['tese_texto'])) {
                    $conteudo['tese_texto'] = $registro['tese_texto'];
                }
                if (blank($existente->ramos) && filled($registro['ramos'])) {
                    $conteudo['ramos'] = $registro['ramos'];
                }

                DB::table('stj_teses')->where('id', $existente->id)->update($regime + $conteudo);
            }
        });

        $cacheManager = app(SearchCacheManager::class);
        if (! $cacheManager->forgetTribunal('stj')) {
            Cache::forget($cacheManager->listingCacheKey('stj_teses'));
        }
    }

    public function down(): void
    {
        // Os novos campos somem no down da migration de schema; as relevâncias inseridas permanecem.
    }
};
