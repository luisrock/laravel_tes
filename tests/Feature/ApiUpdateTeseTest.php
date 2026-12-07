<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * POST /api/tese/{tribunal}/{numero}: atualiza tese_texto e/ou o texto do tema.
 * O campo do tema segue a coluna de cada tabela: STF -> tema_texto ("N - texto"); STJ -> tema.
 */
beforeEach(function () {
    /** Tabelas legadas não são migradas em SQLite; esquema mínimo para o endpoint. */
    $columns = [
        'stf_teses' => ['tema_texto', 'tese_texto', 'situacao'],
        'stj_teses' => ['tema', 'tese_texto', 'situacao'],
    ];

    foreach ($columns as $table => $fields) {
        Schema::create($table, function (Blueprint $blueprint) use ($fields) {
            $blueprint->id();
            $blueprint->unsignedInteger('numero');
            foreach ($fields as $field) {
                $blueprint->text($field)->nullable();
            }
        });
    }

    DB::table('stf_teses')->insert(['numero' => 1503, 'tema_texto' => '1503 - ', 'tese_texto' => '']);
    DB::table('stj_teses')->insert(['numero' => 1480, 'tema' => '', 'tese_texto' => 'Tese original']);
});

function apiUpdateTeseHeaders(): array
{
    return ['Authorization' => 'Bearer '.config('services.api.token')];
}

it('grava o tema do STJ sem tocar na tese', function () {
    $this->postJson('/api/tese/stj/1480', ['tema' => '  Definir se é possível... '], apiUpdateTeseHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.tema', 'Definir se é possível...')
        ->assertJsonPath('data.tese_texto', 'Tese original');
});

it('grava o tema do STF no formato "N - texto" e devolve sem o prefixo', function (string $enviado) {
    $this->postJson('/api/tese/stf/1503', ['tema_texto' => $enviado], apiUpdateTeseHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.tema_texto', 'Direito ao salário-maternidade');

    expect(DB::table('stf_teses')->where('numero', 1503)->value('tema_texto'))
        ->toBe('1503 - Direito ao salário-maternidade');
})->with([
    'sem prefixo' => 'Direito ao salário-maternidade',
    'com prefixo' => '1503 - Direito ao salário-maternidade',
]);

it('limpa o tema com null, mantendo o formato de cada tabela', function () {
    DB::table('stf_teses')->where('numero', 1503)->update(['tema_texto' => '1503 - Algo']);
    DB::table('stj_teses')->where('numero', 1480)->update(['tema' => 'Algo']);

    $this->postJson('/api/tese/stf/1503', ['tema_texto' => null], apiUpdateTeseHeaders())->assertSuccessful();
    $this->postJson('/api/tese/stj/1480', ['tema' => null], apiUpdateTeseHeaders())->assertSuccessful();

    expect(DB::table('stf_teses')->where('numero', 1503)->value('tema_texto'))->toBe('1503 - ')
        ->and(DB::table('stj_teses')->where('numero', 1480)->value('tema'))->toBe('');
});

it('continua atualizando só a tese, como antes', function () {
    $this->postJson('/api/tese/stj/1480', ['tese_texto' => 'Tese nova'], apiUpdateTeseHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.tese_texto', 'Tese nova')
        ->assertJsonPath('data.tema', '');
});

it('atualiza tese e tema na mesma chamada', function () {
    $this->postJson('/api/tese/stj/1480', ['tese_texto' => 'Tese nova', 'tema' => 'Questão nova'], apiUpdateTeseHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.tese_texto', 'Tese nova')
        ->assertJsonPath('data.tema', 'Questão nova');
});

it('rejeita corpo sem nenhum campo', function () {
    $this->postJson('/api/tese/stj/1480', ['outro' => 'x'], apiUpdateTeseHeaders())
        ->assertStatus(422)
        ->assertJsonPath('error', 'Informe tese_texto e/ou tema.');
});

it('rejeita tema vazio', function (string $tribunal, int $numero, string $campo) {
    $this->postJson("/api/tese/{$tribunal}/{$numero}", [$campo => '   '], apiUpdateTeseHeaders())
        ->assertStatus(422)
        ->assertJsonPath('success', false);
})->with([
    'STF' => ['stf', 1503, 'tema_texto'],
    'STJ' => ['stj', 1480, 'tema'],
]);

it('rejeita o nome de campo do outro tribunal', function (string $tribunal, int $numero, string $campoErrado) {
    $this->postJson("/api/tese/{$tribunal}/{$numero}", [$campoErrado => 'Texto'], apiUpdateTeseHeaders())
        ->assertStatus(422)
        ->assertJsonPath('success', false);
})->with([
    'STF com tema' => ['stf', 1503, 'tema'],
    'STJ com tema_texto' => ['stj', 1480, 'tema_texto'],
]);
