<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\MySQLTestCase;

/**
 * Súmulas gravadas pelo painel interno: API por número e página /atualizacoes.
 * Os ids diferem dos números de propósito, para acusar link montado pelo id.
 */
beforeEach(function () {
    if (MySQLTestCase::integrationDatabaseUnavailable()) {
        return;
    }

    if (! Schema::hasTable('update_log')) {
        Schema::create('update_log', function (Blueprint $table) {
            $table->increments('id');
            $table->string('tribunal')->nullable();
            $table->string('tipo')->nullable();
            $table->string('numero')->nullable();
            $table->integer('item_id')->nullable();
            $table->string('col_altered')->nullable();
            $table->mediumText('old_value')->nullable();
            $table->mediumText('new_value')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrent();
            $table->timestamp('created_at')->nullable();
            $table->integer('newsletter')->nullable()->default(0);
        });
    }

    config()->set('services.api.token', 'token-de-teste');

    DB::beginTransaction();

    /** A vinculante tem o menor id: sem o filtro, a API a devolveria no lugar da comum. */
    DB::table('stf_sumulas')->insert([
        stfSumulaRow(30001, 10, true),
        stfSumulaRow(30002, 10, false),
        stfSumulaRow(30003, 63, true),
        stfSumulaRow(30004, 9, true),
    ]);
    DB::table('stj_sumulas')->insert([
        'id' => 30005, 'numero' => 545, 'titulo' => 'Súmula 545', 'texto' => 'Texto da 545', 'isCancelada' => 0,
    ]);
});

afterEach(function () {
    if (MySQLTestCase::integrationDatabaseUnavailable()) {
        return;
    }

    DB::rollBack();
});

/**
 * @return array<string, mixed>
 */
function stfSumulaRow(int $id, int $numero, bool $isVinculante): array
{
    $titulo = $isVinculante ? "Súmula vinculante {$numero}" : "Súmula {$numero}";

    return [
        'id' => $id,
        'numero' => $numero,
        'titulo' => $titulo,
        'texto' => "Texto da {$titulo}",
        'obs' => '',
        'legis' => '',
        'precedentes' => '',
        'is_vinculante' => $isVinculante,
        'aprovadaEm' => '2024-01-01',
        'link' => '',
        'seq' => $id,
    ];
}

function logAtualizacao(string $tribunal, string $tipo, string $numero, int $itemId, bool $isNew = false): void
{
    DB::table('update_log')->insert([
        'tribunal' => $tribunal,
        'tipo' => $tipo,
        'numero' => $numero,
        'item_id' => $itemId,
        'col_altered' => $isNew ? null : 'texto',
        'old_value' => $isNew ? null : 'Texto antigo',
        'new_value' => $isNew ? null : 'Texto novo',
        'updated_at' => DB::raw('NOW()'),
        'created_at' => $isNew ? DB::raw('NOW()') : null,
    ]);
}

/**
 * Títulos da página, na ordem em que aparecem, com o respectivo link.
 *
 * @return array<int, array{titulo: string, link: string}>
 */
function titulosDeAtualizacoes(string $html): array
{
    preg_match_all('/<h4[^>]*>\s*<a href="([^"]+)"[^>]*>(.*?)<\/a>\s*<\/h4>/s', $html, $matches, PREG_SET_ORDER);

    return array_map(fn (array $match): array => [
        'titulo' => trim(preg_replace('/\s+/', ' ', html_entity_decode($match[2]))),
        'link' => $match[1],
    ], $matches);
}

it('devolve a súmula comum do STF quando existe vinculante de mesmo número', function () {
    $this->withToken('token-de-teste')->getJson('/api/sumula/stf/10')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', 30002)
        ->assertJsonPath('data.titulo', 'Súmula 10')
        ->assertJsonPath('data.is_vinculante', 0);
});

it('não devolve a vinculante quando não há súmula comum com o número', function () {
    $this->withToken('token-de-teste')->getJson('/api/sumula/stf/63')->assertNotFound();
});

it('continua devolvendo súmula do STJ, cuja tabela não tem is_vinculante', function () {
    $this->withToken('token-de-teste')->getJson('/api/sumula/stj/545')
        ->assertSuccessful()
        ->assertJsonPath('data.id', 30005);
});

it('mostra título e link pelo número das súmulas em /atualizacoes', function (
    string $tribunal, string $numero, int $itemId, bool $isNew, string $titulo, string $path
) {
    logAtualizacao($tribunal, 'sumula', $numero, $itemId, $isNew);

    $response = $this->get('/atualizacoes')
        ->assertSuccessful()
        ->assertSee($isNew ? 'Novidades (' : 'Alterações (')
        ->assertDontSee("/sumula/{$tribunal}/{$itemId}", false);

    expect(titulosDeAtualizacoes($response->getContent()))
        ->toBe([['titulo' => $titulo, 'link' => url($path)]]);

    $this->get($path)->assertSuccessful();
})->with([
    'súmula do STJ alterada' => ['stj', '545', 30005, false, 'Súmula 545 - STJ', '/sumula/stj/545'],
    'súmula comum do STF alterada' => ['stf', '10', 30002, false, 'Súmula 10 - STF', '/sumula/stf/10'],
    'vinculante nova' => ['stf', 'vinculante 63', 30003, true, 'Súmula vinculante 63 - STF', '/sumula/stf/sv63'],
    'vinculante alterada' => ['stf', 'vinculante 9', 30004, false, 'Súmula Vinculante 9 - STF', '/sumula/stf/sv9'],
]);

it('mantém título e link das teses em /atualizacoes', function () {
    DB::table('stf_teses')->insert(['id' => 30006, 'numero' => 1200, 'tese_texto' => 'Tese do STF']);
    DB::table('stj_teses')->insert(['id' => 30007, 'numero' => 1494, 'tese_texto' => 'Tese do STJ', 'regime' => 'relevancia']);
    logAtualizacao('stf', 'tese', '1200', 30006, isNew: true);
    logAtualizacao('stj', 'tese', '1494', 30007);

    $response = $this->get('/atualizacoes')->assertSuccessful();

    expect(titulosDeAtualizacoes($response->getContent()))->toBe([
        ['titulo' => 'Tema 1200 - STF', 'link' => url('/tese/stf/30006')],
        ['titulo' => 'Tema de Relevância 1494 - STJ', 'link' => url('/tese/stj/30007')],
    ]);
});

it('mostra a situação por extenso quando a alteração é em isCancelada', function (string $old, string $new, string $situacao) {
    logAtualizacao('stj', 'sumula', '545', 30005);
    DB::table('update_log')->where('item_id', 30005)->update([
        'col_altered' => 'isCancelada', 'old_value' => $old, 'new_value' => $new,
    ]);

    $response = $this->get('/atualizacoes')
        ->assertSuccessful()
        ->assertSeeTextInOrder(['Súmula 545', 'Objeto da Atualização:', 'situação', $situacao])
        ->assertDontSee('isCancelada');

    expect($response->getContent())->toMatch('/<p[^>]*>\s*'.$situacao.'\s*<\/p>/');
})->with([
    'cancelada' => ['0', '1', 'Cancelada'],
    'vigente' => ['1', '0', 'Vigente'],
]);

it('mantém coluna e valor originais nas demais alterações', function () {
    logAtualizacao('stj', 'sumula', '545', 30005);

    $this->get('/atualizacoes')
        ->assertSuccessful()
        ->assertSeeTextInOrder(['Objeto da Atualização:', 'texto', 'Texto novo']);
});
