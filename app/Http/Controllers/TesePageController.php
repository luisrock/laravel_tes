<?php

namespace App\Http\Controllers;

use App\Ai\Agents\AcordaoAnalyst;
use App\Models\Quiz;
use App\Models\TeseAnalysisJob;
use App\Services\Ai\AcordaoAnalysisEnqueueService;
use App\Services\ContentViewService;
use App\Support\StjRegime;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;

class TesePageController extends Controller
{
    public function index()
    {
        $route = request()->route()->getName();

        $tribunal = '';
        $tribunal_nome_completo = '';
        $table = '';
        $alltesesroute = '';
        if ($route == 'stftesepage') {
            $tribunal = 'STF';
            $tribunal_nome_completo = 'Supremo Tribunal Federal';
            $table = 'stf_teses';
            $alltesesroute = 'stfalltesespage';
        } elseif ($route == 'stjtesepage') {
            $tribunal = 'STJ';
            $tribunal_nome_completo = 'Superior Tribunal de Justiça';
            $table = 'stj_teses';
            $alltesesroute = 'stjalltesespage';
        } elseif ($route == 'tsttesepage') {
            $tribunal = 'TST';
            $tribunal_nome_completo = 'Tribunal Superior do Trabalho';
            $table = 'tst_teses';
            $alltesesroute = 'tstalltesespage';
        } elseif ($route == 'tnutesepage') {
            $tribunal = 'TNU';
            $tribunal_nome_completo = 'Turma Nacional de Uniformização';
            $table = 'tnu_teses';
            $alltesesroute = 'tnualltesespage';
        } else {
            return redirect()->route('searchpage');
        }

        $tese_param = intval(request()->route('tese'));
        // if no tese param, redirect to all teses page
        if (! $tese_param) {
            return redirect()->route($alltesesroute);
        }

        // Look up by numero first (new canonical URL format)
        $tese = DB::table($table)
            ->select('*')
            ->where('numero', $tese_param)
            ->first();

        if (! $tese) {
            // Fallback: try by id (old URL format) and 301 redirect to canonical
            $tese = DB::table($table)
                ->select('*')
                ->where('id', $tese_param)
                ->first();

            if (! $tese) {
                return redirect()->route($alltesesroute);
            }

            // 301 redirect to canonical URL with numero
            return redirect('/tese/'.strtolower($tribunal).'/'.$tese->numero, 301);
        }

        if ($tribunal == 'TST') {
            $tese->tema_texto = isset($tese->tema) ? (string) $tese->tema : '';
            $tese->tese_texto = isset($tese->texto) ? (string) $tese->texto : '';
            $tese->tese_texto = trim((string) preg_replace('/\s*\|\s*Relator\(a\)?:?.*$/iu', '', $tese->tese_texto));
        } elseif ($tribunal == 'TNU') {
            $tese->tema_texto = isset($tese->tema) ? (string) $tese->tema : '';
            $tese->tese_texto = isset($tese->tese) ? (string) $tese->tese : '';
        }

        $tese_isCancelada = 0;
        $have_tese = ! empty($tese->tese_texto);

        // dd($tese);
        if ($tribunal == 'STF') {

            if (! empty($tese->tema_texto)) {
                if (! Str::endsWith($tese->tema_texto, '.')) {
                    $tese->tema_texto = $tese->tema_texto.'.';
                }
            }
            if ($have_tese) {
                if (! Str::endsWith($tese->tese_texto, '.')) {
                    $tese->tese_texto = $tese->tese_texto.'.';
                }
            } else {
                $tese->tese_texto = '[aguarda julgamento]';
            }
        } elseif ($tribunal == 'STJ') {
            $tese->tema = StjRegime::questao($tese->tema ?? null);
            $tese->tema_texto = $tese->tema ? $tese->numero.' - '.$tese->tema : (string) $tese->numero;
        } elseif ($tribunal == 'TST') {
            $metadataRaw = trim((string) ($tese->tema_texto ?? ''));
            $metadataParts = [];
            $situacao = '';

            if ($metadataRaw !== '') {
                foreach (preg_split('/\s*\|\s*/', $metadataRaw) as $part) {
                    $part = trim($part);
                    if ($part === '') {
                        continue;
                    }

                    if (str_starts_with(strtolower($part), 'status:') || str_starts_with(strtolower($part), 'situação:')) {
                        $situacao = trim((string) preg_replace('/^(status|situação)\s*:\s*/i', '', $part));

                        continue;
                    }

                    $metadataParts[] = $part;
                }
            }

            $tese->acordao_info = implode(' | ', $metadataParts);
            $tese->situacao = $situacao;
        }

        $temaLabel = $tribunal == 'STJ' ? StjRegime::label($tese->regime ?? null) : 'Tema';
        $text = "$tribunal, {$temaLabel} {$tese->tema_texto}";
        if (! empty($tese->tese_texto)) {
            $text .= " TESE: {$tese->tese_texto}";
        } else {
            $text .= ' TESE: [aguarda julgamento]';
        }
        $text = trim($text);
        // remove double spaces inside
        $text = preg_replace('/\s+/', ' ', $text);

        if ($tribunal == 'STF') {
            // add to_be_copied property
            $text .= ' '.$tese->relator.', '.$tese->acordao;
            if (! empty($tese->situacao)) {
                $text .= " ($tese->situacao). ";
            } else {
                $text .= '. ';
            }
            $tese->tempo = '';
            if (isset($tese->aprovadaEm) && $tese->aprovadaEm) {
                $tese->tempo = "Aprovada em {$tese->aprovadaEm}";
            }

            if ($tese->tempo) {
                $text .= $tese->tempo;
            }

            $tese->titulo = "TEMA {$tese->numero}";
            $tese->questao = 'QUESTÃO: '.preg_replace('/^\d+ - /', '', $tese->tema_texto);
            $tese->texto = $tese->tese_texto;
            $tese->text_muted = "$tese->relator, $tese->acordao ($tese->situacao). $tese->tempo.";

            // Gerar link de fallback se estiver vazio, nulo ou com hífen
            if ((empty($tese->link) || $tese->link == '-') && ! empty($tese->acordao)) {
                // Usar o mesmo formato dos links válidos: busca por acordão
                $tese->link = 'https://jurisprudencia.stf.jus.br/pages/search?base=acordaos&sinonimo=true&plural=true&page=1&&pageSize=10&sort=_score&sortBy=desc&isAdvance=true&classeNumeroIncidente='.urlencode($tese->acordao);
            }
        } elseif ($tribunal == 'STJ') {

            // add to_be_copied property
            $text .= ' '.$tese->orgao.', situação: '.$tese->situacao.'. ';
            // Data da situação atual (portal de precedentes); sem ela, cai na data da última verificação
            $dataSituacao = StjRegime::dataSituacao($tese->data_situacao ?? null);
            $tese->tempo = $dataSituacao ? "Situação em {$dataSituacao}" : '';
            if (! $tese->tempo && isset($tese->atualizadaEm) && $tese->atualizadaEm) {
                $tese->tempo = "Última atualização: {$tese->atualizadaEm}";
            }
            if ($tese->tempo) {
                $text .= $tese->tempo;
            }
            $tese->titulo = "TEMA {$tese->numero}";
            $tese->questao = $tese->tema;
            $tese->texto = $tese->tese_texto;
            $tese->text_muted = "{$tese->orgao}. Situação: {$tese->situacao}. {$tese->tempo}.";

            if ($tese->situacao == 'Cancelado' || $tese->situacao == 'Cancelada') {
                $tese_isCancelada = 1;
            }
            if (empty($tese->link)) {
                $tese->link = StjRegime::urlStj($tese->regime ?? null, $tese->numero);
            }
        } elseif ($tribunal == 'TST') {
            $text = "TST, Tema {$tese->numero}";
            if (! empty($tese->acordao_info)) {
                $text .= ". {$tese->acordao_info}";
            }
            if (! empty($tese->tese_texto)) {
                $text .= ". TESE: {$tese->tese_texto}";
            } else {
                $text .= '. TESE: [aguarda publicação da tese vinculante]';
            }
            if (! empty($tese->situacao)) {
                $text .= ". SITUAÇÃO: {$tese->situacao}";
            }

            $tese->questao = '';
            $tese->tempo = '';
            $tese->titulo = "TEMA {$tese->numero}";
            $tese->text_muted = trim((string) ($tese->acordao_info ?? ''));
        } elseif ($tribunal == 'TNU') {
            $text = "TNU, Tema {$tese->numero}";
            if (! empty($tese->tese_texto)) {
                $text .= ". TESE: {$tese->tese_texto}";
            } else {
                $text .= '. TESE: [aguarda julgamento]';
            }
            if (! empty($tese->relator)) {
                $text .= ". Rel.: {$tese->relator}";
            }
            if (! empty($tese->processo)) {
                $text .= ". {$tese->processo}";
            }
            if (! empty($tese->situacao)) {
                $text .= ". Situação: {$tese->situacao}";
            }

            $tese->questao = $tese->tema_texto;
            $tese->titulo = "TEMA {$tese->numero}";
            $tese->isCancelada = ! empty($tese->situacao) && Str::contains($tese->situacao, 'ancelad');
            $tese->tempo = '';
            if (! empty($tese->julgadoEm)) {
                $tese->tempo = "Julgado em {$tese->julgadoEm}";
            }
            if ($tese->tempo) {
                $text .= ". {$tese->tempo}";
            }
            $tese->text_muted = trim(implode('. ', array_filter([
                $tese->relator ?? '',
                $tese->processo ?? '',
                ! empty($tese->situacao) ? "Situação: {$tese->situacao}" : '',
                $tese->tempo,
            ])));
        }

        // if there is no "." at the end of the text, add it
        $text = trim($text);
        if (! Str::endsWith($text, '.')) {
            $text = $text.'.';
        }

        if ($have_tese) {
            $tese->to_be_copied = $text;
        } else {
            $tese->to_be_copied = $text;
        }

        $display_pdf = false;
        $label = $tribunal == 'STJ'
            ? mb_strtoupper(StjRegime::titulo($tese->regime ?? null, $tese->numero))." do $tribunal_nome_completo - $tribunal"
            : "TEMA {$tese->numero} do $tribunal_nome_completo - $tribunal";

        // MOCKUP TESTE IA: Busca as análises recém criadas de IA (não usa filter is_active por enquanto pois estão under test)
        $ai_sections_collection = DB::table('tese_analysis_sections')
            ->where('tese_id', $tese->id)
            ->where('tribunal', $tribunal)
            ->orderBy('generated_at', 'desc')
            ->get();

        $ai_sections = $ai_sections_collection
            ->unique('section_type')
            ->pluck('content', 'section_type');

        $ai_generated_at = $ai_sections_collection->max('generated_at');

        $pending_ai_job = TeseAnalysisJob::where('tese_id', $tese->id)
            ->where('tribunal', strtoupper($tribunal))
            ->whereIn('status', ['queued', 'running'])
            ->exists();

        // Gerar meta description otimizada
        $description = $this->generateMetaDescription($tribunal, $tese->numero, $tese->tema_texto, $tese->tese_texto, $temaLabel);

        // Breadcrumb
        $breadcrumb = [
            ['name' => 'Início', 'url' => url('/')],
            ['name' => 'Índice', 'url' => url('/index')],
            ['name' => "Teses $tribunal", 'url' => route($alltesesroute)],
            ['name' => "{$temaLabel} {$tese->numero}", 'url' => null],
        ];

        $admin = false;
        if (auth()->check()) {
            $admin = auth()->user()->hasRole('admin');
        }

        // Acesso aos acórdãos PDF controlado pela permission 'download_acordaos'.
        // Para restringir a assinantes: remover 'download_acordaos' do role 'registered' no admin.
        $has_acordaos_access = $admin || (auth()->check() && auth()->user()->hasPermissionTo('download_acordaos'));

        // Configuração de Assinaturas (Toggle Global)
        if (! config('subscription.enabled')) {
            $isRegisterwall = true;
            $has_access = $admin || auth()->check();
        } else {
            // Registerwall vs Paywall: se role "registered" tem view_ai_analysis,
            // qualquer usuário logado vê (registerwall). Senão, só quem tem a
            // permissão via subscriber/premium/admin vê (paywall).
            $registeredRole = \Spatie\Permission\Models\Role::findByName('registered', 'web');
            $isRegisterwall = $registeredRole->hasPermissionTo('view_ai_analysis');

            if ($admin) {
                $has_access = true;
            } elseif (auth()->check()) {
                $has_access = auth()->user()->hasPermissionTo('view_ai_analysis');
            } else {
                $has_access = false;
            }
        }

        // Buscar Acórdãos PDF via Eloquent Model para utilizar Presigned URL Accessors
        $acordaos_pdfs = \App\Models\TeseAcordao::where('tese_id', $tese->id)
            ->where('tribunal', $tribunal)
            ->whereNotNull('s3_key')
            ->get();

        // Metered Wall: limitar views diárias de conteúdo premium
        $isMeteredPaywall = false;
        $remainingViews = null;
        $dailyLimit = null;

        $hasAiContent = $ai_sections->isNotEmpty();

        if (auth()->check() && $hasAiContent) {
            $viewService = app(ContentViewService::class);

            if (! $admin) {
                $viewService->recordView(auth()->user(), 'tese', $tese->id, strtolower($tribunal));
            }

            if ($viewService->isMeteredWallEnabled() && $has_access && ! $admin && ! auth()->user()->isSubscriber() && ! auth()->user()->hasAnyRole(['subscriber', 'premium'])) {
                if ($viewService->hasReachedDailyLimit(auth()->user())) {
                    $has_access = false;
                    $isMeteredPaywall = true;
                }
                $remainingViews = $viewService->remainingViews(auth()->user());
                $dailyLimit = $viewService->getDailyLimit(auth()->user());
            }
        }

        // Buscar temas relacionados baseados em palavras-chave similares
        $related_themes = $this->getRelatedThemes($tese->tema_texto ?? $tese->tese_texto ?? '', $tese->numero);

        // Buscar quizzes relacionados (por tribunal ou categoria)
        $related_quizzes = $this->getRelatedQuizzes($tribunal, $tese->tema_texto ?? $tese->tese_texto ?? '');

        // dd($teses);
        if ($tribunal == 'TST') {
            return view('front.tese_tst', compact('tribunal', 'tribunal_nome_completo', 'tese', 'label', 'description', 'admin', 'display_pdf', 'alltesesroute', 'breadcrumb', 'related_themes', 'related_quizzes', 'ai_sections', 'ai_generated_at', 'has_access', 'isRegisterwall', 'acordaos_pdfs', 'pending_ai_job', 'has_acordaos_access', 'have_tese', 'isMeteredPaywall', 'remainingViews', 'dailyLimit'));
        }

        if ($tribunal == 'TNU') {
            return view('front.tese_tnu', compact('tribunal', 'tribunal_nome_completo', 'tese', 'label', 'description', 'admin', 'display_pdf', 'alltesesroute', 'breadcrumb', 'related_themes', 'related_quizzes', 'ai_sections', 'ai_generated_at', 'has_access', 'isRegisterwall', 'acordaos_pdfs', 'pending_ai_job', 'has_acordaos_access', 'have_tese', 'isMeteredPaywall', 'remainingViews', 'dailyLimit'));
        }

        return view('front.tese', compact('tribunal', 'tribunal_nome_completo', 'tese', 'label', 'description', 'admin', 'display_pdf', 'alltesesroute', 'breadcrumb', 'related_themes', 'related_quizzes', 'ai_sections', 'ai_generated_at', 'has_access', 'isRegisterwall', 'acordaos_pdfs', 'pending_ai_job', 'has_acordaos_access', 'have_tese', 'isMeteredPaywall', 'remainingViews', 'dailyLimit'));
    } // end public function

    /**
     * Enfileira a geração de resumos de IA para uma tese (apenas admin).
     */
    public function enqueueAi(Request $request, string $tribunal, int $tese_id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless(auth()->check() && auth()->user()->hasRole('admin'), 403);

        $tribunalUpper = strtoupper($tribunal);

        abort_unless(
            in_array($tribunalUpper, ['STF', 'STJ'], true),
            422,
            'Análise de acórdãos disponível apenas para STF e STJ.',
        );

        abort_unless(
            AcordaoAnalyst::isConfigured(),
            422,
            'Nenhum modelo de IA configurado para análise de acórdãos.',
        );

        $job = app(AcordaoAnalysisEnqueueService::class)->enqueue($tese_id, $tribunalUpper);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $job !== null ? 'queued' : 'unchanged',
                'job_id' => $job?->id,
            ]);
        }

        return redirect()->back();
    }

    /**
     * Gera meta description otimizada para teses específicas
     * Trunca inteligentemente a tese para 155 caracteres
     */
    private function generateMetaDescription($tribunal, $numero, $tema_texto, $tese_texto, $temaLabel = 'Tema')
    {
        try {
            // Começar com "Tema X [Tribunal]:"
            $description = "{$temaLabel} {$numero} {$tribunal}: ";

            // Usar a tese se existir, senão usar o tema
            $conteudo = ! empty($tese_texto) && $tese_texto !== '[aguarda julgamento]'
                ? $tese_texto
                : $tema_texto;

            // Limpar texto
            $conteudo = trim($conteudo);
            $conteudo = preg_replace('/\s+/', ' ', $conteudo); // Remove espaços duplos
            $conteudo = preg_replace('/^\d+ - /', '', $conteudo); // Remove "número - " do início

            // Calcular espaço disponível (155 total - prefixo)
            $prefixo_length = strlen($description);
            $espaco_disponivel = 155 - $prefixo_length - 3; // -3 para "..."

            // Truncar inteligentemente
            if (strlen($conteudo) > $espaco_disponivel) {
                // Tentar cortar em uma palavra completa
                $conteudo_truncado = substr($conteudo, 0, $espaco_disponivel);
                $ultimo_espaco = strrpos($conteudo_truncado, ' ');

                if ($ultimo_espaco !== false && $ultimo_espaco > ($espaco_disponivel * 0.8)) {
                    // Cortar na última palavra se não perder muito conteúdo
                    $conteudo = substr($conteudo, 0, $ultimo_espaco).'...';
                } else {
                    // Cortar direto e adicionar ...
                    $conteudo = $conteudo_truncado.'...';
                }
            }

            $description .= $conteudo;

            return $description;

        } catch (Exception $e) {
            // Fallback em caso de erro
            Log::error('Erro ao gerar meta description de tese: '.$e->getMessage());

            return "{$temaLabel} {$numero} {$tribunal} - Jurisprudência atualizada dos tribunais superiores.";
        }
    }

    /**
     * Busca temas relacionados baseados em palavras-chave similares
     */
    private function getRelatedThemes($texto_tese, $numero_atual)
    {
        try {
            // Extrair palavras-chave do texto da tese
            $palavras = explode(' ', strtolower($texto_tese));

            // Filtrar palavras relevantes (mais de 4 caracteres, não comuns)
            $palavras_comuns = ['sobre', 'para', 'pela', 'pelo', 'pelos', 'pelas', 'entre', 'desde', 'quando', 'sendo', 'tese', 'tema', 'questão'];
            $keywords = array_filter($palavras, function ($palavra) use ($palavras_comuns) {
                return strlen($palavra) > 4 && ! in_array($palavra, $palavras_comuns);
            });

            // Pegar as 5 primeiras palavras relevantes
            $keywords = array_slice(array_values($keywords), 0, 5);

            if (empty($keywords)) {
                return collect([]);
            }

            // Buscar na tabela pesquisas (temas)
            $query = DB::table('pesquisas')
                ->select('id', 'keyword', 'label', 'slug')
                ->whereNotNull('slug')
                ->where(function ($q) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $q->orWhere('keyword', 'LIKE', "%{$keyword}%");
                    }
                });

            $related = $query->limit(6)->get();

            return $related;

        } catch (Exception $e) {
            Log::error('Erro ao buscar temas relacionados: '.$e->getMessage());

            return collect([]);
        }
    }

    /**
     * Busca quizzes relacionados ao tema/tese
     */
    private function getRelatedQuizzes($tribunal, $texto_tese)
    {
        try {
            // Buscar quizzes publicados do mesmo tribunal
            $quizzes = Quiz::published()
                ->withCount('questions')
                ->having('questions_count', '>', 0)
                ->where(function ($query) use ($tribunal, $texto_tese) {
                    // Por tribunal
                    $query->where('tribunal', strtoupper($tribunal));

                    // Ou por palavras-chave no título/descrição
                    if (! empty($texto_tese)) {
                        $palavras = explode(' ', strtolower($texto_tese));
                        $keywords = array_filter($palavras, function ($p) {
                            return strlen($p) > 5;
                        });
                        $keywords = array_slice(array_values($keywords), 0, 3);

                        foreach ($keywords as $keyword) {
                            $query->orWhere('title', 'LIKE', "%{$keyword}%")
                                ->orWhere('description', 'LIKE', "%{$keyword}%")
                                ->orWhere('meta_keywords', 'LIKE', "%{$keyword}%");
                        }
                    }
                })
                ->orderBy('views_count', 'desc')
                ->limit(3)
                ->get();

            return $quizzes;

        } catch (Exception $e) {
            Log::error('Erro ao buscar quizzes relacionados: '.$e->getMessage());

            return collect([]);
        }
    }
}
