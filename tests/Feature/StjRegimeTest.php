<?php

use App\Support\StjRegime;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regime da relevância no STJ: temas repetitivos x temas de relevância (Lei 15.484/2026).
 */
beforeEach(function () {
    /** Tabela legada não é migrada em SQLite; esquema equivalente ao de produção após a migration. */
    Schema::create('stj_teses', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('numero')->unique();
        $table->string('regime', 20)->default('repetitivo');
        $table->string('natureza_tese', 20)->nullable();
        $table->boolean('reafirmacao_jurisprudencia')->default(false);
        $table->text('orgao')->nullable();
        $table->text('tema')->nullable();
        $table->text('tese_texto')->nullable();
        $table->text('ramos')->nullable();
        $table->text('atualizadaEm')->nullable();
        $table->text('situacao')->nullable();
        $table->date('data_situacao')->nullable();
        $table->unsignedInteger('tema_sucessor')->nullable();
        $table->unsignedInteger('tema_antecessor')->nullable();
    });
});

function seedStjRegimeRows(): void
{
    DB::table('stj_teses')->insert([
        ['numero' => 1000, 'regime' => 'repetitivo', 'orgao' => 'PRIMEIRA SEÇÃO', 'tema' => 'Questão repetitiva', 'tese_texto' => 'Tese repetitiva mil', 'situacao' => 'Trânsito em Julgado', 'tema_sucessor' => null, 'tema_antecessor' => null, 'natureza_tese' => null, 'reafirmacao_jurisprudencia' => false],
        ['numero' => 1452, 'regime' => 'repetitivo', 'orgao' => 'CORTE ESPECIAL', 'tema' => 'Gratuidade retroativa', 'tese_texto' => null, 'situacao' => 'Cancelado', 'tema_sucessor' => 1494, 'tema_antecessor' => null, 'natureza_tese' => null, 'reafirmacao_jurisprudencia' => false],
        ['numero' => 1476, 'regime' => 'relevancia', 'orgao' => 'PRIMEIRA SEÇÃO', 'tema' => '', 'tese_texto' => 'É de direito local.', 'situacao' => 'Não cabimento do recurso especial, com fixação de tese negativa', 'tema_sucessor' => null, 'tema_antecessor' => null, 'natureza_tese' => 'negativa', 'reafirmacao_jurisprudencia' => false],
        ['numero' => 1494, 'regime' => 'relevancia', 'orgao' => 'CORTE ESPECIAL', 'tema' => '', 'tese_texto' => 'A gratuidade produz efeitos ex nunc.', 'situacao' => 'Relevância reconhecida com reafirmação de jurisprudência', 'tema_sucessor' => null, 'tema_antecessor' => 1452, 'natureza_tese' => 'positiva', 'reafirmacao_jurisprudencia' => true],
    ]);
}

it('rotula repetitivo e relevância como no portal do STJ', function () {
    expect(StjRegime::label('repetitivo'))->toBe('Tema Repetitivo')
        ->and(StjRegime::label('relevancia'))->toBe('Tema de Relevância')
        ->and(StjRegime::label(null))->toBe('Tema Repetitivo')
        ->and(StjRegime::titulo('relevancia', 1494))->toBe('Tema de Relevância 1494');
});

it('distingue os tipos na listagem do STJ e liga o tema cancelado ao sucessor', function () {
    seedStjRegimeRows();

    $this->get('/teses/stj')
        ->assertSuccessful()
        ->assertSee('Temas Repetitivos e de Relevância')
        ->assertSee('Repetitivos e relevância: o que mudou no STJ')
        ->assertSee('/precedentes-vinculantes-cpc#relevancia', false)
        ->assertSee('Tema de Relevância')
        ->assertSee('Tese negativa')
        ->assertSee('Reafirmação de jurisprudência')
        ->assertSee('Tema de Relevância 1494')
        ->assertSee('Tema Repetitivo 1452')
        ->assertSee('data-regime="relevancia"', false)
        ->assertSee('data-antecessor="1452"', false);
});

it('não mostra o regime da relevância nas listagens de outros tribunais', function () {
    Schema::create('stf_teses', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('numero');
        foreach (['tema_texto', 'tese_texto', 'situacao', 'relator', 'aprovadaEm', 'acordao', 'link'] as $field) {
            $table->text($field)->nullable();
        }
    });
    DB::table('stf_teses')->insert(['numero' => 1, 'tema_texto' => '1 - Tema', 'tese_texto' => 'Tese STF']);

    $this->get('/teses/stf')
        ->assertSuccessful()
        ->assertDontSee('Repetitivos e relevância: o que mudou no STJ')
        ->assertDontSee('aria-label="Filtrar por regime"', false);
});

it('carrega o regime e mantém texto manual no backfill do snapshot', function () {
    DB::table('stj_teses')->insert([
        ['numero' => 1452, 'tema' => 'Gratuidade retroativa', 'tese_texto' => null, 'situacao' => 'Cancelado', 'orgao' => 'CORTE ESPECIAL', 'atualizadaEm' => '01/12/2026'],
        ['numero' => 1475, 'tema' => 'Questão', 'tese_texto' => 'Texto inserido manualmente', 'situacao' => 'Afetado', 'orgao' => 'PRIMEIRA SEÇÃO', 'atualizadaEm' => '01/12/2026'],
    ]);

    $migration = require database_path('migrations/2026_12_06_200100_backfill_stj_teses_regime_from_snapshot.php');
    $migration->up();

    $cancelado = DB::table('stj_teses')->where('numero', 1452)->first();
    expect($cancelado->regime)->toBe('repetitivo')
        ->and((int) $cancelado->tema_sucessor)->toBe(1494)
        ->and($cancelado->data_situacao)->toBe('2026-12-04');

    $sucessor = DB::table('stj_teses')->where('numero', 1494)->first();
    expect($sucessor)->not->toBeNull()
        ->and($sucessor->regime)->toBe('relevancia')
        ->and((bool) $sucessor->reafirmacao_jurisprudencia)->toBeTrue()
        ->and((int) $sucessor->tema_antecessor)->toBe(1452)
        ->and($sucessor->tese_texto)->toContain('ex nunc');

    $manual = DB::table('stj_teses')->where('numero', 1475)->first();
    expect($manual->regime)->toBe('relevancia')
        ->and($manual->tese_texto)->toBe('Texto inserido manualmente')
        ->and($manual->situacao)->toBe('Relevância reconhecida');

    expect(DB::table('stj_teses')->where('numero', 1476)->value('natureza_tese'))->toBe('negativa');
});

it('não faz nada no backfill quando a base está vazia', function () {
    $migration = require database_path('migrations/2026_12_06_200100_backfill_stj_teses_regime_from_snapshot.php');
    $migration->up();

    expect(DB::table('stj_teses')->count())->toBe(0);
});

it('aponta o link de origem para a aba certa do sistema de precedentes do STJ', function () {
    expect(StjRegime::urlStj('relevancia', 1494))->toContain('tipo_pesquisa=E&cod_tema_inicial=1494&cod_tema_final=1494')
        ->and(StjRegime::urlStj('repetitivo', 1000))->toContain('tipo_pesquisa=T&cod_tema_inicial=1000')
        ->and(StjRegime::dataSituacao('2026-12-04'))->toBe('04/12/2026')
        ->and(StjRegime::dataSituacao(null))->toBeNull();
});

it('mostra a data da situação na listagem no lugar da última verificação', function () {
    seedStjRegimeRows();
    DB::table('stj_teses')->where('numero', 1494)->update(['data_situacao' => '2026-12-04', 'atualizadaEm' => '06/12/2026']);

    $this->get('/teses/stj')
        ->assertSuccessful()
        ->assertSee('Relevância reconhecida com reafirmação de jurisprudência, em 04/12/2026');
});

it('expõe o regime da relevância na API pública de teses do STJ', function () {
    seedStjRegimeRows();
    DB::table('stj_teses')->where('numero', 1494)->update(['data_situacao' => '2026-12-04']);

    $this->getJson('/api/public/tese/STJ/1494')
        ->assertSuccessful()
        ->assertJsonPath('data.tipo', 'tese')
        ->assertJsonPath('data.regime', 'relevancia')
        ->assertJsonPath('data.rotulo', 'Tema de Relevância 1494')
        ->assertJsonPath('data.reafirmacao_jurisprudencia', true)
        ->assertJsonPath('data.data_situacao', '2026-12-04')
        ->assertJsonPath('data.tema_antecessor', 1452);

    $this->getJson('/api/public/tese/STJ/1452')
        ->assertSuccessful()
        ->assertJsonPath('data.regime', 'repetitivo')
        ->assertJsonPath('data.tema_sucessor', 1494);
});

it('anuncia temas repetitivos e de relevância do STJ no índice', function () {
    $this->get('/index')
        ->assertSuccessful()
        ->assertSee('Temas Repetitivos e de Relevância do STJ')
        ->assertDontSee('Teses Repetitivas do STJ');
});

it('trata questão vazia ou só com traço como ausente', function () {
    expect(StjRegime::questao('-'))->toBeNull()
        ->and(StjRegime::questao(' — '))->toBeNull()
        ->and(StjRegime::questao(''))->toBeNull()
        ->and(StjRegime::questao(null))->toBeNull()
        ->and(StjRegime::questao(' Definir se a questão é relevante. '))->toBe('Definir se a questão é relevante.');
});

it('não exibe o traço como questão na listagem nem na busca do STJ', function () {
    seedStjRegimeRows();
    DB::table('stj_teses')->where('numero', 1476)->update(['tema' => '-']);

    $listing = $this->get('/teses/stj')->assertSuccessful();
    expect($listing->getContent())->not->toMatch('/tw-italic">\s*-\s*<\/p>/');

    $hits = stj_adjust_query_rep([(array) DB::table('stj_teses')->where('numero', 1476)->first()]);
    expect($hits[0]['trib_rep_tema'])->toBe('');
});
