# PHP-LIB-008 — GouveaTech Money

**Status: parcial.** O código, CI, tag e GitHub Release foram publicados. A missão não está concluída: o pacote ainda precisa ser cadastrado no Packagist, sua sincronização GitHub/Packagist precisa ser configurada e a instalação real em um consumidor independente precisa passar.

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

## Verificações concluídas

- PHP local 8.5.13: 83 testes, 2.022 asserções; sintaxe verificada em 24 arquivos PHP; PHPStan nível 8 sem achados.
- `composer validate --strict`: passou.
- `composer audit --locked`: nenhum advisory encontrado.
- Exemplos executados localmente com valores sintéticos; os rateios conservaram o total.
- GouveaTech Code Audit de conteúdo: 36 arquivos, 0 achados.
- Auditoria de autoria: 1 commit verificado em `HEAD`, 0 achados. A faixa `origin/main..HEAD` retornou 0 commits porque, após o push, `main` e `HEAD` apontavam para o mesmo commit.
- CI do GitHub passou nos 11 jobs (10 combinações Linux/Windows e PHP 8.1–8.5, mais Code Audit) tanto no push para `main` quanto no push da tag. Execuções: <https://github.com/gouveatech/money/actions/runs/49871305995> e <https://github.com/gouveatech/money/actions/runs/49871812291>.

## Bloqueio e próxima etapa

O endpoint público do Packagist respondeu HTTP 404 para `gouveatech/money`; o pacote não estava cadastrado. A autenticação atual do Composer e as variáveis de ambiente consultadas não forneceram usuário/token do Packagist. O cadastro pela API oficial requer o token principal da conta Packagist. Por isso ainda não foi possível registrar o pacote.

As bibliotecas `mailer`, `validator` e `minify` usam o mesmo padrão observado de sincronização: webhook GitHub `web` para `https://packagist.org/api/github`, conteúdo JSON, eventos `push` e `repository_advisory`, TLS verificado e segredo configurado. O segredo não foi lido, copiado nem exposto. A integração de `money` não foi criada porque depende do segredo/token autorizado pelo Packagist. A documentação oficial descreve o cadastro e o acesso GitHub usado para configurar os hooks: <https://packagist.org/apidoc> e <https://packagist.org/about?type=application>.

Após a autorização de publicação no Packagist, concluir em sequência:

1. Cadastrar `https://github.com/gouveatech/money` como `gouveatech/money` no Packagist.
2. Configurar e verificar a sincronização GitHub/Packagist pelo mecanismo da conta autorizada, reproduzindo o padrão acima sem reutilizar segredos de outros repositórios.
3. Criar um consumidor Composer independente fora deste repositório e executar `composer require gouveatech/money` sem repositório `path`.
4. Confirmar que o Composer resolve `v0.1.0`, instala sem dependências de runtime, gera o autoload e executa criação, aritmética, arredondamento, percentuais, rateio e serialização.
5. Registrar as evidências e encerrar a missão somente depois do round-trip real pelo Packagist.

## Limites conhecidos

- O catálogo embutido contém seis moedas; não consulta metadados online e não faz câmbio.
- O núcleo limita valores monetários a 1.024 dígitos, operandos decimais a 1.024 dígitos e 128 casas fracionárias, pesos a 256 dígitos e rateios a 10.000 participantes.
- O formatador nativo atende `pt_BR` e `en_US`; outras localidades ficam a cargo da aplicação.
- A biblioteca é de valores e aritmética; não é um sistema contábil, fiscal, de pagamentos ou financeiro completo e não declara conformidade regulatória.
