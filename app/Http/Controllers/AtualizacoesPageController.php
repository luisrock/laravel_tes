<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AtualizacoesPageController extends Controller
{
    public function get_original_by_item_id($tribunal, $item_id, $tipo)
    {
        $table = "{$tribunal}_{$tipo}s";
        $original = DB::table($table)
            ->select('*')
            ->where('id', $item_id)
            ->first();

        return $original;
    }

    public function index()
    {
        $unwanted_cols = ['ramos', 'situacao']; // Tenho dúvidas se não vamos perder algo... Checar depois

        $display_pdf = '';
        $logs = DB::table('update_log')
            ->select('*')
            // where update_at is less or equal than  7 days ago
            ->where('updated_at', '>=', DB::raw('DATE_SUB(NOW(), INTERVAL 7 DAY)'))
            ->orderBy('id', 'desc')
            ->get();

        $tribunais = [];
        foreach ($logs as $log) {
            $col_altered = $log->col_altered;
            $tribunal = $log->tribunal;
            $updated_at = $log->updated_at;
            $created_at = $log->created_at;
            $log->link = $this->buildLogLink($log);
            if (! array_key_exists($tribunal, $tribunais)) {
                $tribunais[$tribunal] = [];
            }
            if (! array_key_exists('updates', $tribunais[$tribunal])) {
                $tribunais[$tribunal]['updates'] = [];
            }
            if (! array_key_exists('news', $tribunais[$tribunal])) {
                $tribunais[$tribunal]['news'] = [];
            }
            if ($created_at) {
                // if (count($tribunais[$tribunal]['news']) < 3000) {
                // get the original with $log->tema_id
                $original = $this->get_original_by_item_id($tribunal, $log->item_id, $log->tipo);
                if (empty($original)) {
                    continue;
                }
                if (empty($original->texto)) {
                    $original->texto = $original->tese_texto ?? '';
                }
                if (empty($original->texto)) {
                    $original->texto = $original->tese ?? '';
                }
                if (empty($original->texto)) {
                    $original->texto = $original->tema_texto ?? '';
                }
                if (empty($original->texto)) {
                    $original->texto = $original->tema ?? '';
                }
                $log->original = $original;
                $tribunais[$tribunal]['news'][] = $log;
                // }
            } else {
                if (in_array($col_altered, $unwanted_cols)) {
                    continue;
                }
                if (trim($log->old_value) === trim($log->new_value)) {
                    continue;
                }
                // if (count($tribunais[$tribunal]['updates']) < 3000) {
                $tribunais[$tribunal]['updates'][] = $log;
                // }
            }
        }

        // sort tribunais by tribunal, beginning with STF, then STJ, then the others
        $tribunais = collect($tribunais)->sortBy(function ($value, $key) {
            if ($key === 'stf') {
                return 1;
            }
            if ($key === 'stj') {
                return 2;
            }

            return 3;
        })->toArray();

        // dd($tribunais);

        $description = 'Recentes atualizações de Teses de Repercussão Geral, Repetitivos e Relevância e de Súmulas dos tribunais superiores (STF, STJ, TST) e de outros órgãos federais relevantes (TNU, FONAJE/CNJ, CEJ/CJF, TCU, CARF)';

        // Regime (repetitivo x relevância) das teses do STJ alteradas, para o rótulo da seção "Alterações"
        $stjTeseIds = collect($tribunais['stj']['updates'] ?? [])->where('tipo', 'tese')->pluck('item_id')->unique();
        $stj_regimes = $stjTeseIds->isNotEmpty() && Schema::hasColumn('stj_teses', 'regime')
            ? DB::table('stj_teses')->whereIn('id', $stjTeseIds)->pluck('regime', 'id')->all()
            : [];

        return view('front.atualizacoes', compact('tribunais', 'display_pdf', 'description', 'stj_regimes'));
    } // end public function

    /**
     * Súmulas são ligadas pelo número, porque SumulaPageController procura primeiro por ele;
     * vinculantes são gravadas em update_log como "vinculante 63" e usam o prefixo "sv" na URL.
     */
    private function buildLogLink(object $log): string
    {
        if ($log->tipo !== 'sumula') {
            return url("/{$log->tipo}/{$log->tribunal}/{$log->item_id}");
        }

        $numero = preg_replace('/^vinculante\s+/i', 'sv', trim((string) $log->numero));

        return url("/sumula/{$log->tribunal}/{$numero}");
    }
}
