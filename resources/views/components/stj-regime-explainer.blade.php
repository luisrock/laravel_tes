@props(['open' => false])

<details {{ $attributes->merge(['class' => 'tw-group tw-rounded-lg tw-border tw-border-slate-200 tw-bg-slate-50 tw-text-sm tw-text-slate-700']) }} @if($open) open @endif>
    <summary class="tw-cursor-pointer tw-select-none tw-px-4 tw-py-3 tw-font-medium tw-text-slate-800">
        Repetitivos e relevância: o que mudou no STJ
    </summary>
    <div class="tw-px-4 tw-pb-4 tw-space-y-2 tw-leading-relaxed">
        <p class="tw-m-0">
            Com a Lei 15.484/2026, que regulamentou a EC 125/2022, o recurso especial passou a depender da demonstração da
            <strong>relevância da questão de direito federal</strong>. A exigência vale para recursos contra acórdãos publicados a partir
            de 3/9/2026. O STJ passou a afetar <strong>temas de relevância</strong>, que seguem a mesma numeração dos
            <strong>temas repetitivos</strong>.
        </p>
        <p class="tw-m-0">
            Quando julgado pela Corte Especial ou por uma Seção, o tema de relevância gera tese de observância obrigatória
            (art. 927, III-A, do CPC). A relevância pode ser <strong>reconhecida</strong>, inclusive com simples
            <strong>reafirmação de jurisprudência</strong> (rito sumário), ou <strong>recusada</strong> por 2/3 do órgão julgador. Nesse caso,
            ou quando a matéria é declarada fora da competência do STJ, o tribunal fixa uma <strong>tese negativa</strong>, e os recursos
            especiais sobre a mesma questão deixam de ser admitidos.
        </p>
        <p class="tw-m-0">
            Alguns temas repetitivos foram cancelados e convertidos em temas de relevância, com novo número.
            Pesquisar pelo número antigo leva ao tema novo.
            <a href="{{ url('/precedentes-vinculantes-cpc#relevancia') }}" class="tw-font-medium tw-text-brand-700 hover:tw-underline">Entenda a relevância no STJ</a>.
        </p>
    </div>
</details>
