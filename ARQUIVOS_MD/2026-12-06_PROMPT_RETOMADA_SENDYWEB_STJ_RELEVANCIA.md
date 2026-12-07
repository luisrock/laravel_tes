# Prompt de retomada: update do STJ e newsletter no sendyweb (regime da relevância)

Cole este prompt numa nova sessão do Claude Code. Trabalho no **servidor vito**, no sendyweb.

## Quem sou e como trabalhar comigo
Sou o Mauro, juiz federal, professor e desenvolvedor do Teses & Súmulas (T&S). Não programo mais à mão: preciso de código completo e passos exatos. Um passo por vez, uma pergunta por mensagem, esperando meu retorno. Seja direto, mostre evidência, não use travessões. Quando faltar dado, diga o que falta.

## Onde está cada coisa
- **sendyweb** (Flask): GitHub `luisrock/sendyweb`, branch `main`. No vito (`ssh vito@15.229.244.115`), em `/home/carlo/sites/sendy.maurolopes.com.br/`:
  - `repo/`: cópia de trabalho onde editamos; o vito tem push para o GitHub.
  - `current` aponta para `releases/<timestamp>`; `shared/` guarda estado persistente (`.env`, `files/`, `logs/`, `newsletter_draft.json`, `static_html/`, prompts).
  - **Push na `main` faz deploy automático** (webhook, Carlo Bolt, `deploy.sh`, supervisor, gunicorn na porta 8792). Confirmar comigo antes de qualquer push.
- **Sendy** (envio): `/home/vito/newsletter.maurolopes.com.br`, banco `forge_sendy`, marca 1 (T&S), lista 2.
- **Site T&S** (Laravel 12): banco `forge_tes` no vito, tabela `stj_teses`. Código em `luisrock/laravel_tes`.

## Fluxo semanal atual (manual)
Botão **"Preparar"** no sendyweb: download STF, download STJ (Selenium, CSV `STJ_PrecedentesQualificados_*.csv`), update STF, update STJ, reset da newsletter e do rascunho, edições passadas, Update Viewer. Depois preencho as seções (Novas Teses, Teses a Caminho, Julgados de Interesse, Tema da Semana), crio o rascunho no Sendy via API (`send_campaign=0`) e agendo à mão para segunda, 08:00.
O update do STJ está em `updates/stj_local_teses.py`: lê do CSV só `Tema`, `Órgão Julgador`, `Questão submetida a julgamento`, `Tese Firmada`, `Assuntos`, `Situação do Tema`; faz upsert por `numero` em `stj_teses`, com "smart merge" (não apaga tese digitada à mão quando o arquivo vem vazio, truncado ou com "*Aguardando...").

## O que mudou (já feito no site, commit de 06/12/2026 no laravel_tes)
Lei 15.484/2026 (em vigor desde 3/9/2026) e ER 55/2026 do STJ: além dos **temas repetitivos**, há **temas de relevância**, com a mesma numeração. Alguns repetitivos foram cancelados e convertidos em relevância com número novo (**1449→1493, 1451→1495, 1452→1494**); outros mudaram de tipo mantendo o número (1270, 1469).

O **CSV antigo não traz nenhuma relevância**, por isso a base parou em 1478. Já resolvido no site por migration (rodou no deploy):
- Colunas novas em `stj_teses`: `regime` (`repetitivo`|`relevancia`, default `repetitivo`), `natureza_tese` (`positiva`|`negativa`, só relevância), `reafirmacao_jurisprudencia` (bool, rito sumário), `data_situacao` (date, data da situação atual), `tema_sucessor` e `tema_antecessor` (vínculo da conversão).
- Carga inicial a partir do snapshot da API do STJ de 06/12/2026 (`database/data/stj_precedentes_2026_12_06.json` no laravel_tes): 17 relevâncias inseridas (1479 a 1495), total 1.495 (1.472 repetitivos, 23 relevâncias).
- O update atual (CSV) continua compatível: não grava nessas colunas, e temas novos do CSV entram como `repetitivo` pelo default.

## A nova fonte: API JSON do portal de precedentes do STJ
```
POST https://sistemas.web.stj.jus.br/api/portal-precedentes-bff/tema
Content-Type: application/json
```
Corpo **sem** o envelope `filtros` (com envelope dá HTTP 500):
```json
{"textoLivre":null,"tipo":null,"numero":null,"tribunalOrigem":null,"orgaoJulgador":null,"processo":null,"ramoDireito":null,"momento":null,"ministro":null,"ministroAtual":null,"ordenacao":"NUMBER","direcao":"DESC","pagina":0,"contagem":3000,"filtroLateral":false,"rrc":null,"suspensao":null,"origem":null,"dataInicio":null,"dataFim":null}
```
- Testado do MacBook sem cookies: HTTP 200, 2.347 registros numa chamada (8 MB, cerca de 19 s). **Ainda não testado a partir do vito** (primeiro passo).
- `content[]`, campos úteis: `tipoPrecedenteStj` (T repetitivo, E relevância, C controvérsia, I IAC; só T e E entram na base), `codRrTema` (número), `nomeOrgaoJgdr` (já em caixa alta, igual ao banco), `nomeRamoDireito`, `descRrTema` (questão, HTML), `descTeseFirmada` (HTML; "*Aguardando..." é placeholder), `descTipoSituacaoTemaStj` (situação atual), `situacao[]` (histórico com `dataSituacao` [a,m,d]; **usar a data mais recente**), `indRelevancia` (N = tese negativa), `indReafirmacaoJurisprudencia` (S = rito sumário), `correlacoes[]` (vínculos: num repetitivo cancelado, `descTipoPrecedente`="Tema de Relevância" + `descTipoCorrelacao`="Origem" dá o sucessor; na relevância, "Tema Repetitivo" + "Origem" dá o antecessor).
- Alternativa: `POST .../tema/exportar` devolve o mesmo conteúdo em XLSX, sem os sinalizadores estruturados.
- **Assuntos**: só o CSV antigo tem. Decisão: temas novos ficam só com o ramo básico (`nomeRamoDireito`); os antigos mantêm o que têm. Enquanto o CSV existir, pode-se continuar usando os assuntos dele.
- Regras de conteúdo da carga (seguir as mesmas): para repetitivos, a API pode atualizar situação/tese/questão com o smart merge atual; para relevâncias, textos só preenchem lacunas; tese "*Aguardando..." vira null.

## Objetivos, em ordem
1. Testar a API a partir do vito (curl e Python), incluindo tempo e tamanho.
2. Novo `updates/stj_local_teses.py` (ou módulo novo) usando a API: normalização (HTML para texto, `\xa0`, data mais recente), upsert por `numero` incluindo as colunas novas, smart merge preservado, e vínculos sucessor/antecessor. Manter o contrato de retorno do `request_rep` (o JS do painel depende dele). CSV vira fallback (só para assuntos, enquanto existir).
3. Trocar no "Preparar" o download Selenium do STJ pela chamada à API (guardar o JSON em `files/stj/` com timestamp, como hoje se guarda o CSV).
4. Diff entre execuções, que alimenta o Update Viewer e a newsletter: temas novos, teses fixadas, teses negativas, conversões (repetitivo cancelado → relevância), mudanças de situação.
5. Newsletter: nas seções do STJ, rotular "Tema Repetitivo N" ou "Tema de Relevância N" (a API autenticada `GET /api/tese/stj/{n}` do site já devolve a coluna `regime`); avaliar um bloco fixo para conversões.

## Como testar sem estragar a base real
A base de produção **já está com os dados novos**. Isso é bom: o novo update rodado sobre ela deve produzir **zero mudanças indevidas** (idempotência). Para testar o diff:
- No MacBook há o estado anterior: `/Users/maurolopes/phpSites/backup/stj_regime_2026-12-06/stj_teses_antes_regime_2026-12-06.sql` (dump da `stj_teses` antes da migration) e o JSON completo da API `stj_api_tema_2026-12-06.json`.
- O sendyweb tem modo `environment='test'` (banco `forge_tes_test`, resetado a partir de `forge_tes_dump.sql`). Atualizar esse dump antes de usar.
- Sugestão: rodar primeiro em `forge_tes_test`, comparar com produção, e só depois apontar para `forge_tes`.

## Primeiro passo
Teste a API a partir do vito e me mostre o resultado. Não altere nada ainda.
