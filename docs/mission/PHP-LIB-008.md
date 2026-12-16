# PHP-LIB-008 — GouveaTech Money

**Status: concluída.** O pacote `gouveatech/money` foi publicado no Packagist, sua sincronização automática está ativa e a instalação em consumidor independente passou. A homologação final não encontrou defeitos.

Data do registro: 16/12/2026
Agente: Capivara (Codex)
Repositório: <https://github.com/gouveatech/money>

## Implementação publicada

- `Money` imutável com valores em unidades menores representadas como strings decimais inteiras; soma, subtração, comparação, multiplicação, divisão e percentuais sem `float`, BCMath ou GMP.
- Catálogo offline BRL, USD, EUR, GBP, JPY e KWD; moedas da aplicação podem ser declaradas sem estado global. O recorte é identificado como `SIX-ISO-4217-List-One-2026-12-16` e documentado nos dois READMEs.
- Sete políticas de arredondamento explícitas, tratamento de valores negativos, exceções específicas, limites de recursos, rateio igual e ponderado, formatação determinística e round-trip de array/JSON.
- `composer.json` exige somente PHP em runtime. O lockfile tem 0 pacotes de runtime e 27 dependências de desenvolvimento.
- Documentação em inglês e português, changelog, contribuição, segurança, licença MIT, exemplos de carrinho/desconto/comissão/parcelas, despesa compartilhada e receita ponderada, além de CI Linux/Windows para PHP 8.1–8.5.

## GitHub e publicação

- O repositório já existia como público e vazio; foi reutilizado.
- A descrição oficial e os tópicos `allocation`, `composer`, `currency`, `decimal-arithmetic`, `exact-arithmetic`, `library`, `money`, `php` e `rounding` foram aplicados.
- O relato privado de vulnerabilidades foi habilitado e confirmado como ativo.
- Commit de código: `c8a08624bcd732204d12dc184dcdcf21e4b9fc47`, autoria e committer `Angelo Gouvea <256850759+angelogouvea-lab@users.noreply.github.com>`.
- Tag imutável publicada: `v0.1.0`.
- GitHub Release: <https://github.com/gouveatech/money/releases/tag/v0.1.0>.
- Página Packagist: <https://packagist.org/packages/gouveatech/money>; versão publicada e resolvida: `v0.1.0`, com atualização automática habilitada.
- A integração GitHub → Packagist está ativa no webhook `web`, endpoint `/api/github`, eventos `push` e `repository_advisory`, TLS verificado. O segredo não foi lido nem exposto.

## Verificações concluídas

- PHP local 8.5.13: 83 testes, 2.022 asserções; sintaxe verificada em 24 arquivos PHP; PHPStan nível 8 sem achados.
- `composer validate --strict`: passou.
- `composer audit --locked`: nenhum advisory encontrado.
- Exemplos executados localmente com valores sintéticos; os rateios conservaram o total.
- GouveaTech Code Audit de conteúdo: 36 arquivos, 0 achados.
- Auditoria de autoria: 1 commit verificado em `HEAD`, 0 achados. A faixa `origin/main..HEAD` retornou 0 commits porque, após o push, `main` e `HEAD` apontavam para o mesmo commit.
- CI do GitHub passou nos 11 jobs (10 combinações Linux/Windows e PHP 8.1–8.5, mais Code Audit) tanto no push para `main` quanto no push da tag. Execuções: <https://github.com/gouveatech/money/actions/runs/49871305995> e <https://github.com/gouveatech/money/actions/runs/49871812291>.
- Consumidor independente criado em `C:\Users\User\AppData\Local\Temp\gouveatech-money-consumer-PHP-LIB-008-FINAL`, fora do repositório, sem repositório Composer `path`. `composer require gouveatech/money --no-interaction --prefer-dist` resolveu e instalou `v0.1.0` do dist Packagist; o lock confirma o repositório GitHub `gouveatech/money`, ref `c8a08624bcd732204d12dc184dcdcf21e4b9fc47`, e nenhum pacote adicional de runtime nem pacote de desenvolvimento.
- O autoload PSR-4 `GouveaTech\\Money\\` apontou para o pacote instalado em `vendor/gouveatech/money/src/`. O manifesto publicado exige somente PHP `^8.1`; portanto, não há dependências de runtime além da plataforma PHP.
- Homologação executável no consumidor: 60 verificações aprovadas, cobrindo carregamento/autoload, criação e moedas, precisão, aritmética, comparação, arredondamentos, quantização, percentuais, rateios, formatação, JSON, validações de entradas inválidas e ausência de repositório local. `php -l` também passou; Composer não reportou advisories.

## Encerramento PHP-LIB-008

A resolução e a instalação foram feitas pelo Packagist em um consumidor Composer limpo e independente, sem instalação local via `path`. O pacote `v0.1.0`, origem, autoload, superfície pública e ausência de dependências de runtime foram confirmados. As 60 verificações passaram e nenhum defeito foi encontrado; não houve correção de código necessária. A tag e o GitHub Release existentes foram preservados.

## Limites conhecidos

- O catálogo embutido contém seis moedas; não consulta metadados online e não faz câmbio.
- O núcleo limita valores monetários a 1.024 dígitos, operandos decimais a 1.024 dígitos e 128 casas fracionárias, pesos a 256 dígitos e rateios a 10.000 participantes.
- O formatador nativo atende `pt_BR` e `en_US`; outras localidades ficam a cargo da aplicação.
- A biblioteca é de valores e aritmética; não é um sistema contábil, fiscal, de pagamentos ou financeiro completo e não declara conformidade regulatória.
