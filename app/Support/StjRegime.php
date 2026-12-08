<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Rótulos dos regimes de precedentes do STJ (repetitivo x relevância), conforme o portal de
 * precedentes do STJ ("Tema Repetitivo" / "Tema de Relevância").
 */
class StjRegime
{
    public const REPETITIVO = 'repetitivo';

    public const RELEVANCIA = 'relevancia';

    public static function isRelevancia(?string $regime): bool
    {
        return $regime === self::RELEVANCIA;
    }

    public static function label(?string $regime): string
    {
        return self::isRelevancia($regime) ? 'Tema de Relevância' : 'Tema Repetitivo';
    }

    /**
     * Página do tema no sistema de precedentes do STJ (tipo_pesquisa T = repetitivo, E = relevância).
     */
    public static function urlStj(?string $regime, int|string $numero): string
    {
        $tipoPesquisa = self::isRelevancia($regime) ? 'E' : 'T';

        return "https://processo.stj.jus.br/repetitivos/temas_repetitivos/pesquisa.jsp?novaConsulta=true&tipo_pesquisa={$tipoPesquisa}&cod_tema_inicial={$numero}&cod_tema_final={$numero}";
    }

    /**
     * data_situacao (Y-m-d) no formato dd/mm/aaaa; null se não houver data.
     */
    public static function dataSituacao(?string $dataSituacao): ?string
    {
        return blank($dataSituacao) ? null : Carbon::parse($dataSituacao)->format('d/m/Y');
    }

    /**
     * Texto da questão submetida; null quando o STJ não a informa (vazio ou só um traço, como ficou gravado
     * em algumas relevâncias com tese negativa ou reafirmação de jurisprudência).
     */
    public static function questao(?string $tema): ?string
    {
        $tema = trim((string) $tema);

        return ($tema === '' || preg_match('/^[\-–—.]+$/u', $tema)) ? null : $tema;
    }

    public static function titulo(?string $regime, int|string $numero): string
    {
        return self::label($regime).' '.$numero;
    }
}
