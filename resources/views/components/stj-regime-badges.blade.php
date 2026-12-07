@props(['regime' => null, 'natureza' => null, 'reafirmacao' => false])

@php
    $isRelevancia = \App\Support\StjRegime::isRelevancia($regime);
@endphp

<span {{ $attributes->merge(['class' => 'tw-inline-flex tw-flex-wrap tw-items-center tw-gap-1.5']) }}>
    <span class="tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded tw-text-xs tw-font-medium tw-border {{ $isRelevancia ? 'tw-bg-indigo-50 tw-text-indigo-800 tw-border-indigo-200' : 'tw-bg-slate-50 tw-text-slate-700 tw-border-slate-200' }}">
        {{ \App\Support\StjRegime::label($regime) }}
    </span>
    @if($isRelevancia && $natureza === 'negativa')
        <span class="tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded tw-text-xs tw-font-medium tw-border tw-bg-amber-50 tw-text-amber-800 tw-border-amber-200"
            title="O STJ rejeitou a relevância da questão e fixou tese negativa">
            Tese negativa
        </span>
    @endif
    @if($isRelevancia && $reafirmacao)
        <span class="tw-inline-flex tw-items-center tw-px-2 tw-py-0.5 tw-rounded tw-text-xs tw-font-medium tw-border tw-bg-white tw-text-slate-600 tw-border-slate-200"
            title="Rito sumário (art. 255-S do RISTJ): relevância reconhecida com reafirmação da jurisprudência dominante">
            Reafirmação de jurisprudência
        </span>
    @endif
</span>
