# GouveaTech Money

Uma biblioteca PHP leve, precisa e independente de frameworks para valores monetários imutáveis, operações com moedas, cálculos decimais exatos, arredondamento configurável, percentuais e rateio. Possui zero dependências obrigatórias em runtime e não exige BCMath, GMP ou intl.

[Read in English](README.md)

- PHP 8.1 a 8.5; Composer 2.
- Strings decimais e unidades menores inteiras. A aritmética monetária nunca converte para ponto flutuante.
- Valores imutáveis e validação explícita de compatibilidade de moedas.
- Catálogo BRL, USD, EUR, GBP, JPY e KWD, além de moedas definidas pela aplicação.
- Arredondamento explícito, percentuais exatos e rateios igualitários ou ponderados determinísticos.
- Representações decimais e JSON canônicas; formatação previsível para `pt_BR` e `en_US`.

> **Status:** a biblioteca permanece na linha 0.x. A API pública pode mudar antes da versão 1.0.

## Instalação

```bash
composer require gouveatech/money
```

## Início rápido

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\Money\Money;
use GouveaTech\Money\RoundingMode;

$preco = Money::of('19.90', 'BRL');
$subtotal = $preco->multiplyByInteger(3);
$desconto = $subtotal->percentage('10');
$total = $subtotal->subtract($desconto);

echo $total->decimal();          // 53.73
echo $total->format('pt_BR');   // R$ 53,73

$partes = Money::of('10.00', 'BRL')->allocateEqual(3)->parts();
echo implode(', ', array_map(static fn (Money $valor): string => $valor->decimal(), $partes));
// 3.34, 3.33, 3.33

$terco = Money::of('10.00', 'BRL')->divideBy(3, RoundingMode::HALF_UP);
echo $terco->decimal(); // 3.33; use allocateEqual() se as partes precisarem conservar o total
```

A API aceita strings decimais. `Money::of(19.90, 'BRL')` é rejeitado, mesmo que o PHP pudesse converter esse float. Não há conversão cambial implícita.

## Modelo e limites

`Money` armazena uma string de inteiro com sinal na unidade menor da moeda. Não usa aritmética de inteiro nativo para valores monetários, então representa valores maiores que `PHP_INT_MAX` e que a faixa inteira segura dos números IEEE-754. Resultados são validados antes de criar novos objetos.

| Entrada ou resultado | Limite |
|---|---:|
| Inteiro de unidades menores | 1.024 dígitos |
| Operando decimal | 1.024 dígitos no total e até 128 casas fracionárias |
| Multiplicação intermediária | 2.048 dígitos |
| Escala de moeda personalizada | 0 a 18 casas |
| Rateio | 10.000 participantes |
| Peso individual | 256 dígitos |

Entradas acima desses limites são recusadas antes de operações custosas. São limites de recursos da biblioteca, não limites de saldo ou de moeda. PHP 32 bits e 64 bits usam a mesma representação em string.

## Moedas

O catálogo inicial é um recorte offline dos metadados de unidade menor da ISO 4217:

| Código | Casas | Exemplo |
|---|---:|---|
| BRL | 2 | `123.45` |
| USD | 2 | `123.45` |
| EUR | 2 | `123.45` |
| GBP | 2 | `123.45` |
| JPY | 0 | `123` |
| KWD | 3 | `123.456` |

O identificador do recorte é `SIX-ISO-4217-List-One-2026-12-16`: os seis pares de código e unidade menor foram conferidos nessa data na lista atual de moedas e fundos ISO 4217 publicada pela SIX, agência de manutenção da norma. Consulte [códigos e listas atuais da SIX](https://www.six-group.com/en/products-services/financial-information/market-reference-data/data-standards.html). O catálogo é versionado com esse recorte e não é consultado online em runtime. Ele não representa a lista ISO 4217 completa.

Uma aplicação pode definir um código próprio de três letras, sem alterar estado global:

```php
use GouveaTech\Money\Currency;
use GouveaTech\Money\Money;

$token = Currency::custom('TOK', 4);
$valor = Money::of('12.3400', $token);
```

Os códigos nativos não podem ser redefinidos com outra escala. Uma moeda customizada é metadado fornecido pela aplicação e não é declarada como ISO 4217.

## Criação e leitura

```php
$preco = Money::of('19.90', 'BRL');
$zero = Money::zero('JPY');
$porUnidades = Money::fromMinorUnits('12345678901234567890', 'USD');
$copia = Money::from($preco);

$preco->decimal();       // "19.90", com escala fixa da moeda
$preco->minorUnits();    // "1990", string de inteiro canônica
$preco->currency()->code();
$preco->currency()->minorUnit();
```

A sintaxe aceita é decimal simples em base 10, com `.` como separador: sinal opcional, dígitos e parte fracionária opcional. Vírgulas, espaços, notação exponencial, `NAN`, `INF` e floats são recusados.

A criação não arredonda silenciosamente dígitos não zero além da escala monetária. Assim, `Money::of('2.675', 'USD')` lança exceção. Informe a política ao quantizar a entrada:

```php
$preco = Money::of('2.675', 'USD', RoundingMode::HALF_EVEN); // 2.68
```

Casas extras iguais a zero não alteram o valor e são aceitas: `Money::of('2.6700', 'USD')` resulta em `2.67`.

## Aritmética

As operações retornam novos objetos e preservam o valor original.

```php
$soma = $preco->add(Money::of('0.10', 'USD'));
$diferenca = $soma->subtract(Money::of('0.20', 'USD'));
$negativo = $diferenca->negate();
$positivo = $negativo->absolute();
$escalado = $preco->multiplyByInteger(3);
$ajustado = $preco->multiplyByDecimal('1.075', RoundingMode::HALF_EVEN);
$terco = $preco->divideBy('3', RoundingMode::HALF_UP);

Money::minimum($esquerdo, $direito);
Money::maximum($esquerdo, $direito);
$preco->compare($outro); // -1, 0 ou 1
$preco->equals($outro);
$preco->isZero();
$preco->isPositive();
$preco->isNegative();
```

O divisor pode ser inteiro ou string decimal. A divisão sempre exige uma política de arredondamento e recusa divisor zero. Soma, subtração e comparação entre moedas ou escalas incompatíveis lançam `IncompatibleCurrencyException`; a biblioteca não consulta câmbio nem converte moedas.

## Arredondamento

`RoundingMode` deixa a política explícita. Em valores que não empatam, os modos `HALF_*` escolhem a unidade menor mais próxima. No empate exato:

| Modo | Comportamento |
|---|---|
| `HALF_UP` | Afasta de zero |
| `HALF_EVEN` | Escolhe a unidade menor par mais próxima |
| `HALF_DOWN` | Aproxima de zero |
| `UP` | Afasta de zero se houver qualquer resto |
| `DOWN` | Aproxima de zero |
| `CEILING` | Aproxima de mais infinito |
| `FLOOR` | Aproxima de menos infinito |

Multiplicação decimal e percentuais usam `HALF_EVEN` por padrão. A divisão e a criação que descartaria casas não zero exigem política explícita. Para `-2.675` com duas casas, `HALF_UP` retorna `-2.68` e `HALF_EVEN` retorna `-2.66`.

## Percentuais

Percentuais são strings decimais em pontos percentuais: `'12.5'` significa 12,5%, e `'0.75'` significa 0,75%. Não use sinal `%` nem float.

```php
$subtotal = Money::of('59.70', 'BRL');
$desconto = $subtotal->percentage('10');           // 5.97
$comDesconto = $subtotal->subtract($desconto);     // 53.73
$comissao = $subtotal->percentage('17.375');       // 10.37 (HALF_EVEN)
$comTaxa = $subtotal->withPercentage('12.5');      // soma 12,5%, com um único arredondamento
```

A multiplicação exata é arredondada apenas ao produzir o resultado monetário. O padrão é `HALF_EVEN`, mas pode ser substituído por outro `RoundingMode`.

## Rateio

`allocateEqual()` distribui unidades restantes começando pela primeira pessoa. `allocateWeighted()` usa o método do maior resto; empates seguem a ordem da lista. Ambos rateiam primeiro o valor absoluto e depois restauram o sinal, conservando também totais negativos.

```php
$despesa = Money::of('10.00', 'BRL');
$igual = $despesa->allocateEqual(3)->parts();
// 3.34, 3.33, 3.33

$receita = Money::of('100.00', 'BRL');
$ponderado = $receita->allocateWeighted([1, 2, 3])->parts();
// 16.67, 33.33, 50.00
```

Pesos devem ser inteiros positivos, nativos ou strings de inteiros. Pesos negativos, zero, fracionários ou float, coleções vazias e listas com chaves são recusados. O resultado oferece `parts()`, `total()` e `count()`. A soma das partes é validada contra o total original.

## Formatação

`decimal()` é o valor canônico para persistência, sempre com `.` e a escala da moeda. `format()` é somente para exibição: não interpreta entradas nem modifica a localidade global.

```php
Money::of('1234.56', 'BRL')->format('pt_BR'); // R$ 1.234,56
Money::of('1234.56', 'USD')->format('en_US'); // $1,234.56
```

O formatador embutido atende `pt_BR` e `en_US`. A aplicação pode formatar outras localidades com um formatador próprio, inclusive a extensão opcional `intl`, usando a string decimal canônica como fonte. Não converta valores grandes para float para exibir.

## Serialização e persistência

Money é serializado como objeto com valor decimal e unidades menores em strings. Nunca é serializado como número JSON.

```php
$valor = Money::of('19.90', 'BRL');
$json = json_encode($valor, JSON_THROW_ON_ERROR);
$copia = Money::fromArray(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
```

Exemplo JSON:

```json
{"currency":"BRL","minor_unit":2,"amount":"19.90","minor_units":"1990"}
```

Persista `amount` em coluna `DECIMAL` com precisão suficiente ou `minor_units` em texto. Por exemplo, um adaptador pode associar `amount` a `DECIMAL(1024, 2)` quando suportado, ou gravar a string de inteiro e o código da moeda em colunas separadas. Confira o limite do banco: muitos suportam menos que 1.024 dígitos. No PostgreSQL, associe uma string decimal a `NUMERIC`; no MySQL, escolha a precisão suportada pelo servidor. A biblioteca não conecta a bancos.

Em APIs REST e JSON, envie valores e unidades menores como strings e o código da moeda em campo separado.

## Exceções

Todas as exceções da biblioteca herdam de `MoneyException`:

- `InvalidCurrencyException`: moeda desconhecida ou metadados inválidos.
- `IncompatibleCurrencyException`: operação com moedas ou escalas incompatíveis.
- `InvalidMoneyAmountException`: entrada malformada, float implícito ou serialização inconsistente.
- `MoneyLimitException`: limite de recurso documentado excedido.
- `DivisionByZeroException`: divisor zero.
- `InvalidRoundingModeException`: nome não suportado em `RoundingMode::fromName()`.
- `InvalidOperationException`: localidade ou operação não suportada.
- `InvalidAllocationException`: participantes, pesos ou resultado de rateio inválidos.

## Exemplos

O diretório [`examples/`](examples/) contém exemplos executáveis de carrinho de compras, desconto, comissão, parcelamento, rateio de despesas e distribuição de receita. Para parcelas ou partes que precisam somar o total original, use `allocateEqual()`.

## Desenvolvimento

```bash
composer install
composer lint
composer test
composer analyse
composer audit --locked
```

Os testes usam valores sintéticos determinísticos. Não conectam a meios de pagamento, bancos ou bases de clientes.

## Escopo

O pacote é uma biblioteca de valores e aritmética. Não é um sistema contábil, fiscal, de pagamentos, câmbio ou financeiro completo e não declara conformidade regulatória. Regras fiscais, taxas de câmbio, arredondamento de dinheiro físico, limites de persistência e políticas de negócio pertencem à aplicação consumidora.

## Licença

O release `0.2.1` mantém os termos source-available introduzidos em `0.2.0`: licença MIT, Commons Clause 1.0 e adendo GouveaTech de integração comercial e atribuição 1.0. Permite uso, estudo, modificação, redistribuição gratuita e integração em software comercial e SaaS pago com funcionalidade independente substancial, inclusive quando Money contribui substancialmente para o valor do produto. Continua restrita a venda ou hospedagem da própria Money ou de pacote renomeado ou alterado superficialmente que seja essencialmente equivalente. Preserve os avisos originais e identifique corretamente a autoria. O release publicado `v0.1.0` continua sob os termos MIT originais. Esta não é uma licença Open Source aprovada pela OSI. Consulte [LICENSE](LICENSE).
