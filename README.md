# Woohoo Labs. Larva

[![Latest Version on Packagist][ico-version]][link-version]
[![Software License][ico-license]](LICENSE)
[![Build Status][ico-build]][link-build]
[![Coverage Status][ico-coverage]][link-coverage]
[![Quality Score][ico-code-quality]][link-code-quality]
[![Total Downloads][ico-downloads]][link-downloads]
[![Gitter][ico-support]][link-support]

**Woohoo Labs. Larva is an efficient and minimal database abstraction library.**

## Table of Contents

* [Introduction](#introduction)
* [Install](#install)
* [Basic Usage](#basic-usage)
* [Advanced Usage](#advanced-usage)
* [Examples](#examples)
* [Versioning](#versioning)
* [Change Log](#change-log)
* [Contributing](#contributing)
* [Support](#support)
* [Credits](#credits)
* [License](#license)

## Introduction

## Install

Larva requires PHP 8.4 or later and [Composer](https://getcomposer.org).

#### Add Larva to your composer.json:

To install this library, run the command below and you will get the latest version:

```bash
$ composer require woohoolabs/larva
```

> Note: The tests and examples won't be downloaded by default. You have to use `composer require woohoolabs/larva --prefer-source`
or clone the repository if you need them.

## Basic Usage

Omit `modes` from the MySQL connection settings, or pass `null`, to use Larva’s
default SQL modes. An explicit list replaces the defaults for that connection.
For example, `["ANSI_QUOTES"]` enables only that mode and `[]` disables all modes.

## Advanced Usage

### Comparing column values

```php
use WoohooLabs\Larva\Type\ColumnType;

$normalizer = $connection->getColumnValueNormalizer();
$normalizer->isEquivalent(ColumnType::Decimal, "7.5000", "7.5"); // true
```

Comparisons are symmetric. They leave bound parameters and fetched values
unchanged. `Strict` uses strict PHP equality. SQL `NULL` is distinct from any
non-null value. `NeverEquivalent` never compares equal, even for two nulls.

- `Boolean` accepts the matching boolean, integer and string forms of zero and one.
- `Integer` and `Decimal` compare signed integers and fixed-point strings
  exactly, ignoring padding and insignificant zeros. Supply decimal strings
  to avoid rounding. A PHP float never substitutes for a decimal string.
- `Date`, `Time`, `DateTime` and `Timestamp` use calendar dates and local
  times with up to six fractional digits. Trailing fractional zeros are
  ignored. Keep the same session time zone throughout a unit of work.
  MySQL `Time` also supports signed durations longer than a day.
- `UuidString` ignores case in canonical hyphenated UUID strings. `Binary` compares
  bytes exactly. Use `Binary` for UUIDs stored as raw bytes.
- `Json` ignores object key order, whitespace between tokens and equivalent
  string escapes. Array order, scalar types and the exact spelling of numbers
  matter. Different strings with invalid JSON or duplicate keys cause a write.

Pass `columnValueNormalizer` to `MySqlPdoConnection` or its factory settings
to customize comparisons. Split connections use the writer's normalizer.
Extend `MySqlColumnValueNormalizer` or `AbstractColumnValueNormalizer` and
override only the relevant protected methods, for example `normalizeJson()`.
Return a string comparison key or `null` when equivalence is uncertain.

### Query builders

Pass unquoted column names to `orderByAttribute()` and `groupBy()`. Both accept
qualified names such as `s.id`. For SQL expressions, use `orderByExpression()`
or `groupByExpression()`. Migrate calls such as `groupBy("YEAR(created_at)")`
to `groupByExpression("YEAR(created_at)")` when upgrading to 0.8.

Raw conditions and assignments accept named PDO parameters, for example
`raw("score BETWEEN :low AND :high", ["high" => 10, "low" => 1])`.
Use a distinct name per placeholder and one PDO parameter style per statement.
When combining raw SQL with builder-generated `?` placeholders, pass positional
parameters to the raw fragments as well.

`inValues("id", [])` matches no rows. `notInValues("id", [])` throws an
`InvalidArgumentException`. Handle an empty exclusion list explicitly when the
intended result is to match every row.

The MySQL update builder requires an explicit WHERE condition. To update every
row intentionally, pass a constant predicate to this query:

```php
UpdateQueryBuilder::create()
    ->table("items")
    ->setValue("needs_sync", true)
    ->where(
        ConditionBuilder::create()
            ->raw("1 = 1")
    )
    ->execute($connection);
```

Pass `null`, `true` or `false` to `is()` and `isNot()`. The strings `NULL`,
`TRUE`, `FALSE` and `UNKNOWN` are also accepted, regardless of case.

### Executing writes and counting rows

Choose one method per write on the connection or command builder.

- `execute(): void` throws on failure, including in PDO silent mode. It preserves
  driver exceptions so callers can distinguish duplicate keys from other errors.
- `tryExecute(): bool` returns false on database failure, including a PDO exception.
  It returns true even if no rows matched. Invalid builder arguments still throw.
- `executeStatement(): int` returns the row count for INSERT, UPDATE and DELETE.
  Failures throw. Use the count when the number of matches matters.

`beginTransaction()`, `commit()` and `rollback()` return `void`. A driver
exception propagates unchanged. A `false` result from PDO raises a
`RuntimeException`, including in silent mode. A split connection changes
its read routing only after the transaction operation succeeds.

Check the results of `tryExecute()` and `executeStatement()`. Both carry
`#[NoDiscard]` on the interfaces and implementations. PHPStan checks ignored
calls, and PHP 8.5+ warns at runtime.
The library still supports PHP 8.4.

```php
$affectedRows = UpdateQueryBuilder::create()
    ->table("documents")
    ->setValue("title", $title)
    ->setRawValue("version", "version + 1")
    ->where(
        ConditionBuilder::create()
            ->columnToValue("id", "=", $id)
            ->and()
            ->columnToValue("version", "=", $expectedVersion)
    )
    ->executeStatement($connection);
```

With a unique `id`, this update returns `1` on success and `0` if the document
is missing or its version has changed. Incrementing the version ensures that
a matching row changes even when the title stays the same.

For raw SQL, call `$connection->executeStatement($sql, $params)`. Larva reads
the count from the executed PDO statement on the writer without another query.
The driver and its options determine how unchanged rows and upserts count.
A failed statement throws an exception even in PDO silent mode.

For an ordinary UPDATE, `$connection->getUpdateRowCountMode()` reports
whether the writer counts changed rows (`ChangedRows`) or matching rows
(`MatchedRows`). MySQL defaults to the former. To count matches, pass
`options: [Pdo\Mysql::ATTR_FOUND_ROWS => true]` when creating the connection.
The choice affects every statement on that connection. Upsert counts have
their own semantics.

Use `$connection->fetchCurrentRows($selectBuilder)` to check the current
state on the writer, for example after an ambiguous zero-row write in a
transaction. MySQL uses a shared locking read unless the builder specifies
a lock. The original builder is unchanged. For ordinary reads use `fetchAll()`.

### Expressions in INSERT values

Use an `Expression` for a value that MySQL should compute. Each expression
takes a trusted SQL literal and an optional list of positional parameters.
Bind external values with `?` placeholders. Ordinary strings are always bound
as data, including strings that look like SQL.

```php
use WoohooLabs\Larva\Query\Expression;
use WoohooLabs\Larva\Query\Insert\InsertQueryBuilder;

$insert = InsertQueryBuilder::create()
    ->into("messages")
    ->columns(["id", "available_at"])
    ->multipleValues([
        [1, new Expression("UTC_TIMESTAMP(6)")],
        [2, new Expression("DATE_ADD(UTC_TIMESTAMP(6), INTERVAL ? SECOND)", [$delay])],
        [3, null],
    ]);
$insert->execute($connection);
```

Both `values()` and `multipleValues()` preserve the order of bindings across
rows, followed by any parameters in the duplicate key assignments.

### Insert or update on a duplicate key

`onDuplicateKeyUpdate()` binds the values of an associative array to the
columns to update. With `onDuplicateKeyUpdateExpression()`, supply a SQL
expression and its parameters. Both methods work with VALUES and INSERT … SELECT.

```php
$insert = InsertQueryBuilder::create()
    ->into("items")
    ->columns(["id", "label"])
    ->multipleValues([[1, "one"], [2, "two"]])
    ->valuesAlias("incoming")
    ->onDuplicateKeyUpdateExpression("label", "incoming.label")
    ->onDuplicateKeyUpdate(["needs_sync" => true]);

$insert->execute($connection);
```

The optional VALUES row alias requires MySQL 8.0.19 or later. For INSERT … SELECT,
refer to the source table's alias in the update expression. Use `selectValue()`
for values supplied by the application. For example, with a unique index on
`webhook_key`, this statement keeps the first queued request on redelivery.

```php
$source = SelectQueryBuilder::create()
    ->selectColumn("id", "i")
    ->selectValue($webhookKey)
    ->from("integrations", "i")
    ->where(
        ConditionBuilder::create()
            ->columnToValue("id", "=", $integrationId)
    );

InsertQueryBuilder::create()
    ->into("requests")
    ->columns(["integration_id", "webhook_key"])
    ->select($source)
    ->onDuplicateKeyUpdateExpression("webhook_key", "requests.webhook_key")
    ->execute($connection);
```

## Examples

Run `make up` from the project directory and open [the example](http://localhost:8080).
Docker Compose starts Nginx, PHP-FPM and a MySQL database with sample data for
the [queries in the example](examples/index.php). Run `make down` when you finish.

## Versioning

This library follows [SemVer v2.0.0](https://semver.org/).

## Change Log

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Testing

Run `make test` with Docker Compose to install the locked dependencies and run
the unit and MySQL integration tests. Run `make qa` to include PHPStan and
PHP_CodeSniffer. See the [testing guide](CONTRIBUTING.md#testing) for version
overrides, individual tests and running PHPUnit directly.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Support

Please see [SUPPORT](SUPPORT.md) for details.

## Credits

- [Máté Kocsis][link-author]
- [All Contributors][link-contributors]

## License

The MIT License (MIT). Please see the [License File](LICENSE) for more information.

[ico-version]: https://img.shields.io/packagist/v/woohoolabs/larva.svg
[ico-license]: https://img.shields.io/badge/license-MIT-brightgreen.svg
[ico-build]: https://img.shields.io/github/workflow/status/woohoolabs/larva/Continuous%20Integration
[ico-coverage]: https://img.shields.io/codecov/c/github/woohoolabs/larva
[ico-code-quality]: https://img.shields.io/scrutinizer/g/woohoolabs/larva.svg
[ico-downloads]: https://img.shields.io/packagist/dt/woohoolabs/larva.svg
[ico-support]: https://badges.gitter.im/woohoolabs/larva.svg

[link-version]: https://packagist.org/packages/woohoolabs/larva
[link-build]: https://github.com/woohoolabs/larva/actions
[link-coverage]: https://codecov.io/gh/woohoolabs/larva
[link-code-quality]: https://scrutinizer-ci.com/g/woohoolabs/larva
[link-downloads]: https://packagist.org/packages/woohoolabs/larva
[link-author]: https://github.com/kocsismate
[link-contributors]: ../../contributors
[link-support]: https://gitter.im/woohoolabs/larva?utm_source=badge&utm_medium=badge&utm_campaign=pr-badge
