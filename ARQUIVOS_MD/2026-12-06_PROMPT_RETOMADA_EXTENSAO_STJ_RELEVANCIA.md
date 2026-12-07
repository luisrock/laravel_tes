# Prompt de retomada: extensão do Chrome e o regime da relevância do STJ

Cole este prompt numa nova sessão do Claude Code, na pasta da extensão.

## Quem sou e como trabalhar comigo
Sou o Mauro, juiz federal, professor e desenvolvedor do Teses & Súmulas (T&S). Não programo mais à mão: preciso de código completo e passos exatos. Um passo por vez, uma pergunta por mensagem, esperando meu retorno. Seja direto, mostre evidência, não use travessões.

## Onde está a extensão
- GitHub `luisrock/tes_chrome`, última versão **2.0.1** (15/07/2026).
- Atenção: a cópia em `~/chromeExtensions/tes_chrome` no MacBook está parada na 0.0.9 (2022). Antes de tudo, `git pull` (ou trabalhar no Mac mini, se lá estiver a cópia atual).
- Arquivos que falam com o site: `js/sidepanel.js` (`GET ${SITE_URL}/api/public/${tipo}/${orgao}/${numero}`, linha ~121; usa `d.situacao` ~193) e `js/tes.js` (`POST ${SITE_URL}/api/unified-search`, só contagens).

## O que mudou no site (commit de 06/12/2026 no laravel_tes)
O STJ passou a ter, além dos **temas repetitivos**, **temas de relevância** (Lei 15.484/2026), com a mesma numeração. Alguns repetitivos foram cancelados e convertidos (1452 → 1494, 1449 → 1493, 1451 → 1495).

A **API pública** `GET /api/public/tese/STJ/{n}` ganhou campos novos, só para o STJ (as chaves antigas não mudaram; a chave `tipo` continua significando tese/súmula):
```json
{
  "tribunal": "STJ", "tipo": "tese", "numero": 1494, "texto": "...", "tema": "", "tese": "...",
  "situacao": "Relevância reconhecida com reafirmação de jurisprudência",
  "url": "https://tesesesumulas.com.br/tese/stj/1494",
  "regime": "relevancia",
  "rotulo": "Tema de Relevância 1494",
  "natureza_tese": "positiva",
  "reafirmacao_jurisprudencia": true,
  "data_situacao": "2026-12-04",
  "tema_sucessor": null,
  "tema_antecessor": 1452
}
```
- `regime`: `repetitivo` ou `relevancia`. `rotulo`: texto pronto para exibir ("Tema Repetitivo N" ou "Tema de Relevância N").
- `natureza_tese`: `negativa` quando o STJ rejeitou a relevância e fixou tese negativa (ex.: 1476).
- `tema_sucessor` (no repetitivo cancelado) e `tema_antecessor` (na relevância): vínculo da conversão.
- Em reafirmações sumárias, `tema` (questão) vem vazio; só a tese vem preenchida.
- No site, o padrão visual adotado: etiqueta "Tema de Relevância" (índigo discreto), "Tese negativa" (âmbar), "Reafirmação de jurisprudência" (neutra), e aviso "convertido no Tema de Relevância N" com link.

Outros consumidores conhecidos da API (logs do nginx, dez/2026): o sendyweb usa a API autenticada `GET /api/tese/{stf|stj}/{n}`; a extensão usa `/api/public/...` e `/api/unified-search`. Há chamadas `POST /api/` (busca antiga) vindas de navegador; nela, os resultados do STJ agora trazem `trib_rep_regime`, `trib_rep_natureza`, `trib_rep_reafirmacao` e `trib_rep_data_situacao`.

## Objetivos, em ordem
1. Atualizar a cópia local e localizar onde o painel lateral monta o cabeçalho da tese do STJ.
2. Usar `rotulo` no título, com fallback para o formato atual quando o campo não vier (respostas antigas ou outros tribunais).
3. Mostrar as etiquetas de relevância (negativa, reafirmação) e, quando houver `tema_sucessor`, um link para o tema novo.
4. Verificar o parser de referências (`js/refs.js`, `tests/run-refs.js`): "Tema 1494" e "Tema de Relevância 1494" devem ser reconhecidos.
5. Testes, bump de versão, changelog e pacote para a Web Store (`scripts/teszip.sh`).

## Primeiro passo
Confirme a versão local da extensão e mostre o trecho do `sidepanel.js` que renderiza a resposta de `/api/public/tese`. Não altere nada ainda.
