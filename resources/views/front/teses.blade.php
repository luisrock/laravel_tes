@extends('front.base')

@section('page-title', $label)

@section('content')

    <!-- Page Content -->

    <!-- Page Content -->

    <div class="tw-max-w-5xl tw-mx-auto tw-px-4 tw-pt-6 md:tw-pt-8">
        <section class="tw-bg-white tw-shadow-sm tw-rounded-xl tw-p-6 md:tw-p-8 tw-space-y-3 tw-border tw-border-slate-200">
            <h1 class="tw-text-2xl md:tw-text-3xl tw-font-bold tw-text-slate-800 tw-m-0">{{ $label }}</h1>
            <p class="tw-text-slate-600 tw-text-lg tw-leading-relaxed tw-m-0">
                Faça uma <a href="{{ route('searchpage') }}" class="tw-text-brand-600 hover:tw-text-brand-800 tw-font-medium hover:tw-underline">pesquisa</a> ou veja as
                <a href="{{ route('alltemaspage') }}" class="tw-text-brand-600 hover:tw-text-brand-800 tw-font-medium hover:tw-underline">pesquisas prontas</a>.
                @if ($admin)
                    <br><a href="{{ route('admin') }}" class="tw-text-sm tw-text-slate-400 hover:tw-text-slate-600">Admin</a>
                @endif
            </p>
        </section>
    </div>
    <!-- END Hero -->

    <!-- Breadcrumb -->
    @if(isset($breadcrumb))
    <div class="tw-max-w-5xl tw-mx-auto tw-px-4 tw-pt-4 tw-pb-2">
        <x-breadcrumb :items="$breadcrumb" />
    </div>
    @endif
    <!-- END Breadcrumb -->

    <div class="tw-max-w-5xl tw-mx-auto tw-px-4 tw-pb-10" id="content-results">

        <!-- Results -->

        <div class="tw-bg-white tw-shadow-sm tw-rounded-xl tw-border tw-border-slate-200 tw-overflow-hidden">
            <div class="tw-p-6 md:tw-p-8">
                
                <!-- Search Container -->
                <div id="search-container" class="tw-hidden tw-mb-6 tw-p-4 tw-bg-slate-50 tw-border tw-border-slate-200 tw-rounded-xl">
                    <div class="tw-flex tw-items-stretch tw-gap-3">
                        <div class="tw-relative tw-flex-grow">
                            <div class="tw-absolute tw-inset-y-0 tw-left-0 tw-pl-3 tw-flex tw-items-center tw-pointer-events-none">
                                <i class="fa fa-search tw-text-slate-400"></i>
                            </div>
                            <input type="text" class="tw-block tw-w-full tw-pl-10 tw-pr-3 tw-py-2.5 tw-border tw-border-slate-300 tw-rounded-lg tw-text-slate-900 placeholder:tw-text-slate-400 focus:tw-outline-none focus:tw-ring-2 focus:tw-ring-brand-500 focus:tw-border-brand-500 sm:tw-text-sm"
                                id="table-search-input"
                                placeholder="Pesquisar por tema, número, texto, {{ $tribunal == 'STF' ? 'relator' : 'órgão julgador' }}...">
                        </div>
                        <button class="tw-inline-flex tw-items-center tw-justify-center tw-rounded-lg tw-border tw-border-slate-300 tw-bg-white tw-px-4 tw-text-slate-600 hover:tw-bg-slate-50 hover:tw-text-slate-800 tw-transition-colors" type="button" id="clear-search-btn" style="display:none;">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                    <div class="tw-flex tw-items-center tw-justify-between tw-mt-2">
                        <small class="tw-text-slate-500">Digite para filtrar instantaneamente.</small>
                        <label class="tw-flex tw-items-center tw-gap-2 tw-cursor-pointer tw-select-none tw-group">
                            <input type="checkbox" id="search-number-only" class="tw-h-4 tw-w-4 tw-rounded tw-border-slate-300 tw-accent-brand-600 tw-cursor-pointer">
                            <span class="tw-text-xs tw-text-slate-500 group-has-[:checked]:tw-text-brand-600 tw-transition-colors">
                                Número do Tema
                            </span>
                        </label>
                    </div>
                </div>
                <!-- END Search Container -->

                @if ($tribunal == 'STJ')
                    <x-stj-regime-explainer class="tw-mb-6" />
                @endif

                <div class="tw-flex tw-flex-col sm:tw-flex-row tw-justify-between tw-items-start sm:tw-items-center tw-gap-4 tw-mb-6 tw-pb-4 tw-border-b tw-border-slate-100">
                    <div class="tw-flex tw-items-center tw-gap-2">
                        <span class="tw-px-2.5 tw-py-0.5 tw-rounded-full tw-text-xs tw-font-medium tw-bg-blue-100 tw-text-blue-800">Teses</span>
                        <span class="tw-text-slate-600 tw-font-medium">{{ $tribunal }}</span>
                        <span class="tw-text-slate-400 text-sm">(<span id="results-count">{{ $count }}</span> resultados)</span>
                    </div>
                    <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
                        @if ($tribunal == 'STJ')
                            <div class="tw-inline-flex tw-rounded-lg tw-border tw-border-slate-300 tw-overflow-hidden tw-text-sm" role="group" aria-label="Filtrar por regime">
                                <button type="button" class="js-regime-filter tw-px-3 tw-py-2 tw-font-medium tw-bg-slate-100 tw-text-slate-800" data-regime="">Todos</button>
                                <button type="button" class="js-regime-filter tw-px-3 tw-py-2 tw-font-medium tw-bg-white tw-text-slate-600 tw-border-l tw-border-slate-300" data-regime="repetitivo">Repetitivos</button>
                                <button type="button" class="js-regime-filter tw-px-3 tw-py-2 tw-font-medium tw-bg-white tw-text-slate-600 tw-border-l tw-border-slate-300" data-regime="relevancia">Relevância</button>
                            </div>
                        @endif
                        <button class="tw-inline-flex tw-items-center tw-gap-2 tw-px-4 tw-py-2 tw-bg-white tw-border tw-border-slate-300 tw-rounded-lg tw-text-sm tw-font-medium tw-text-slate-700 hover:tw-bg-slate-50 hover:tw-text-brand-600 tw-transition-colors" id="toggle-search-btn">
                            <i class="fa fa-search"></i> Buscar na lista
                        </button>
                    </div>
                </div>

                <div class="tw-space-y-4" id="teses-list">
                    @foreach ($teses as $tes)
                        @php
                            $has_ai = in_array((int) ($tes->id ?? 0), $teses_with_ai);
                            $has_pending = $admin && in_array((int) ($tes->id ?? 0), $pending_job_ids);
                        @endphp
                        <div class="tese-item tw-block tw-bg-white tw-border tw-border-slate-200 tw-rounded-lg tw-p-6 hover:tw-border-brand-300 hover:tw-shadow-sm tw-transition-all" data-numero="{{ $tes->numero }}" data-regime="{{ $tes->regime ?? '' }}" data-antecessor="{{ $tes->tema_antecessor ?? '' }}">

                            <div class="tw-flex tw-items-center tw-justify-between tw-mb-3">
                                <h4 class="tw-text-lg tw-font-semibold tw-m-0 tw-flex tw-items-center tw-gap-3 tw-flex-wrap">
                                    <a href="{{ route($tese_route, ['tese' => $tes->numero]) }}" class="tw-text-brand-600 hover:tw-text-brand-800 hover:tw-underline tw-underline-offset-2 {{ $tes->isCancelada ? 'tw-text-slate-500 tw-line-through' : '' }}">
                                        TEMA {{ $tes->numero }}
                                    </a>
                                    @if ($tribunal == 'STJ')
                                        <x-stj-regime-badges :regime="$tes->regime ?? null" :natureza="$tes->natureza_tese ?? null" :reafirmacao="(bool) ($tes->reafirmacao_jurisprudencia ?? false)" />
                                    @endif
                                    @if($has_ai)
                                        <x-ia-badge size="sm" :url="route($tese_route, ['tese' => $tes->numero])" />
                                    @endif
                                    @if($admin && !$has_ai && in_array($tribunal, ['STF', 'STJ']))
                                        @php
                                            $canEnqueue = !empty($tes->tese_texto)
                                                && in_array((int) ($tes->id ?? 0), $teses_with_acordaos_ids);
                                        @endphp
                                        @if($canEnqueue)
                                            @if($has_pending)
                                                <span class="tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded-lg tw-text-xs tw-font-medium tw-bg-slate-100 tw-text-slate-400 tw-border tw-border-slate-200 tw-opacity-60 tw-cursor-not-allowed">
                                                    <i class="fas fa-clock tw-mr-1"></i> Solicitado
                                                </span>
                                            @else
                                                <button type="button"
                                                    class="js-enqueue-ai tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded-lg tw-text-xs tw-font-medium tw-bg-violet-100 tw-text-violet-800 tw-border tw-border-violet-200 hover:tw-bg-violet-200 tw-transition-colors tw-cursor-pointer"
                                                    data-enqueue-url="{{ route('tese.enqueue_ai', ['tribunal' => $tribunal, 'tese_id' => $tes->id]) }}"
                                                    data-csrf="{{ csrf_token() }}">
                                                    <i class="fas fa-robot tw-mr-1"></i> Resumir com IA
                                                </button>
                                            @endif
                                        @endif
                                    @endif
                                </h4>
                                @if(isset($tes->situacao))
                                    <span class="tw-inline-flex tw-items-center tw-px-2.5 tw-py-0.5 tw-rounded-full tw-text-xs tw-font-medium {{ $tes->isCancelada ? 'tw-bg-red-100 tw-text-red-800' : 'tw-bg-slate-100 tw-text-slate-600' }}">
                                        {{ $tes->situacao }}
                                    </span>
                                @endif
                            </div>

                            @if ($tribunal == 'STJ' && ! empty($tes->tema_sucessor))
                                <p class="tw-text-sm tw-mb-3 tw-text-slate-700">
                                    Convertido no
                                    <a href="{{ route($tese_route, ['tese' => $tes->tema_sucessor]) }}" class="tw-font-medium tw-text-brand-600 hover:tw-text-brand-800 hover:tw-underline">Tema de Relevância {{ $tes->tema_sucessor }}</a>.
                                </p>
                            @endif
                            @if ($tribunal == 'STJ' && ! empty($tes->tema_antecessor))
                                <p class="tw-text-sm tw-mb-3 tw-text-slate-500">
                                    Originado do
                                    <a href="{{ route($tese_route, ['tese' => $tes->tema_antecessor]) }}" class="tw-text-brand-600 hover:tw-text-brand-800 hover:tw-underline">Tema Repetitivo {{ $tes->tema_antecessor }}</a>, cancelado.
                                </p>
                            @endif

                            @if(filled($tes->tema_pure_text ?? null))
                            <p class="tw-text-slate-500 tw-text-sm tw-mb-3 tw-italic">
                                {{ $tes->tema_pure_text }}
                            </p>
                            @endif
                            
                            <div class="tw-prose tw-prose-slate tw-max-w-none tw-mb-4">
                                <p class="tw-text-slate-800 tw-font-semibold tw-leading-relaxed">
                                    {{ $tes->tese_texto }}
                                </p>
                            </div>

                            <div class="tw-flex tw-justify-between tw-items-center tw-pt-3 tw-border-t tw-border-slate-50 tw-text-xs tw-text-slate-500">
                                <x-save-to-collection-btn type="tese" :tribunal="strtolower($tribunal)" :contentId="$tes->id" />
                                <div>
                                    @if ($tribunal == 'STF')
                                        <span>
                                            {{ $tes->relator }}, {{ $tes->acordao }} ({{ $tes->situacao }}). {{ $tes->tempo }}
                                        </span>
                                    @elseif($tribunal == 'STJ')
                                        <span>
                                            {{ $tes->orgao }}. Situação: {{ $tes->situacao }}{{ $tes->situacao_data ?? '' }}. {{ $tes->tempo }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                <div id="no-results-message" class="tw-hidden tw-text-center tw-py-12">
                    <div class="tw-inline-flex tw-items-center tw-justify-center tw-w-12 tw-h-12 tw-rounded-full tw-bg-slate-100 tw-mb-4">
                        <i class="fa fa-search tw-text-slate-400"></i>
                    </div>
                    <h3 class="tw-text-lg tw-font-medium tw-text-slate-900">Nenhum resultado encontrado</h3>
                    <p class="tw-text-slate-500">Tente ajustar sua busca.</p>
                </div>

            </div>
        </div>
        <!-- END Results -->

    </div>

@endsection

@section('scripts')
    {{-- Inline script for simple filtering to avoid external dependency issues --}}
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('table-search-input');
        const clearBtn = document.getElementById('clear-search-btn');
        const toggleBtn = document.getElementById('toggle-search-btn');
        const searchContainer = document.getElementById('search-container');
        const numberOnlyCheckbox = document.getElementById('search-number-only');
        const items = document.querySelectorAll('.tese-item');
        const noResults = document.getElementById('no-results-message');
        const countSpan = document.getElementById('results-count');
        const defaultPlaceholder = searchInput.placeholder;

        toggleBtn.addEventListener('click', function() {
            searchContainer.classList.toggle('tw-hidden');
            if (!searchContainer.classList.contains('tw-hidden')) {
                searchInput.focus();
            }
        });

        numberOnlyCheckbox.addEventListener('change', function() {
            searchInput.placeholder = this.checked
                ? 'Digite o número exato do tema...'
                : defaultPlaceholder;
            searchInput.dispatchEvent(new Event('input'));
        });

        const regimeButtons = document.querySelectorAll('.js-regime-filter');
        let regimeAtivo = '';

        regimeButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                regimeAtivo = btn.dataset.regime;
                regimeButtons.forEach(function(b) {
                    const ativo = b === btn;
                    b.classList.toggle('tw-bg-slate-100', ativo);
                    b.classList.toggle('tw-text-slate-800', ativo);
                    b.classList.toggle('tw-bg-white', !ativo);
                    b.classList.toggle('tw-text-slate-600', !ativo);
                });
                runFilter();
            });
        });

        function runFilter() {
            const term = searchInput.value.trim();
            const numberOnly = numberOnlyCheckbox.checked;
            let visibleCount = 0;

            items.forEach(function(item) {
                let matches = false;
                if (term === '') {
                    matches = true;
                } else if (numberOnly) {
                    // Número antigo (tema cancelado e convertido) também encontra o tema novo
                    matches = (item.dataset.numero || '').trim() === term
                        || (item.dataset.antecessor || '').trim() === term;
                } else {
                    matches = item.textContent.toLowerCase().includes(term.toLowerCase());
                }
                if (matches && regimeAtivo !== '') {
                    matches = item.dataset.regime === regimeAtivo;
                }

                item.style.display = matches ? 'block' : 'none';
                if (matches) visibleCount++;
            });

            if (countSpan) countSpan.textContent = visibleCount;
            noResults.classList.toggle('tw-hidden', visibleCount > 0);
        }

        let timeout = null;
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            clearBtn.style.display = this.value.trim() ? 'inline-flex' : 'none';
            timeout = setTimeout(runFilter, 300);
        });

        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        });

        // Enqueue IA via AJAX (sem recarregar a página)
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.js-enqueue-ai');
            if (!btn) return;

            btn.disabled = true;
            btn.classList.add('tw-opacity-50', 'tw-cursor-not-allowed');
            btn.classList.remove('hover:tw-bg-violet-200', 'tw-cursor-pointer');

            fetch(btn.dataset.enqueueUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': btn.dataset.csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
            }).then(function(response) {
                if (response.ok) {
                    btn.outerHTML = '<span class="tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded-lg tw-text-xs tw-font-medium tw-bg-slate-100 tw-text-slate-400 tw-border tw-border-slate-200 tw-opacity-60 tw-cursor-not-allowed"><i class="fas fa-clock tw-mr-1"></i> Solicitado</span>';
                } else {
                    btn.disabled = false;
                    btn.classList.remove('tw-opacity-50', 'tw-cursor-not-allowed');
                    btn.classList.add('hover:tw-bg-violet-200', 'tw-cursor-pointer');
                }
            }).catch(function() {
                btn.disabled = false;
                btn.classList.remove('tw-opacity-50', 'tw-cursor-not-allowed');
                btn.classList.add('hover:tw-bg-violet-200', 'tw-cursor-pointer');
            });
        });
    });
    </script>
@endsection
