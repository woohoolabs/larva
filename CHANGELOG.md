## Unreleased

ADDED:

CHANGED:

REMOVED:

DEPRECATED:

FIXED:

## 0.12.0 - 2026-12-25

ADDED:

- Use `WoohooLabs\Larva\Query\Expression` to insert SQL expressions with positional parameters in MySQL `values()` and `multipleValues()` calls.

## 0.11.1 - 2026-12-19

REMOVED:

- Remove unnecessary `#[NoDiscard]` attributes from queries, getters, factories and helpers. Explicit success flags and affected row counts still require handling.

## 0.11.0 - 2026-12-19

ADDED:

- Mark queries and required results with `#[NoDiscard]`. PHP 8.5+ warns when callers discard these results. PHPStan also checks callers on PHP 8.4. Mark overrides with `#[Override]`.
- Use `tryExecute()` for an explicit success flag on connections and DML builders. A statement that matches no rows still succeeds.

CHANGED:

- **Breaking change.** `execute()` now returns `void` and throws on database failure even in silent mode. Custom connections and DML builders must implement both methods.
- **Breaking change.** `ConnectionInterface::beginTransaction()`, `commit()` and `rollback()` return `void` and must throw on failure. Remove boolean checks and update custom connections and test doubles.

## 0.10.0 - 2026-12-19

ADDED:

- Report the writer's UPDATE row count semantics via `getUpdateRowCountMode()`. Read current rows through `fetchCurrentRows()` with writer routing and database-specific locking.
- Compare column values through `ConnectionInterface::getColumnValueNormalizer()`. MySQL connections accept a custom `columnValueNormalizer`. A split connection uses the writer's normalizer.
- Override individual protected methods on `AbstractColumnValueNormalizer` for database-specific comparisons. Precise decimal and JSON comparisons preserve significant digits.

CHANGED:

- **Breaking change.** Connection implementations must provide `getUpdateRowCountMode()`, `fetchCurrentRows()` and `getColumnValueNormalizer()`. Use `DefaultColumnValueNormalizer` for portable rules.

## 0.9.0 - 2026-12-18

ADDED:

- Return the driver's affected row count from `executeStatement()` on connections and INSERT, UPDATE and DELETE builders. The existing `execute()` still returns a boolean.

CHANGED:

- **Breaking change.** Custom implementations of `ConnectionInterface` must add `executeStatement(string $sql, array $params = []): int`. Custom insert, update and delete builders must add `executeStatement(ConnectionInterface $connection): int`.

## 0.8.1 - 2026-12-10

ADDED:

- Add array and iterable PHPDoc types for bound parameters, query results, query clauses and query log entries.

FIXED:

- Preserve the column prefix in a `NOT IN` subquery condition.

## 0.8.0 - 2026-12-10

ADDED:

- Support MySQL INSERT … ON DUPLICATE KEY UPDATE for VALUES and SELECT sources, including bound update values, SQL expressions and optional VALUES row aliases.
- Add selectValue() for bound values in SELECT projections.
- Test on PHP 8.4, 8.5 and 8.6 with PHPUnit 13.

BC BREAKS:

- Run Larva on PHP 8.4 or later. Custom implementations of the connection and query builder interfaces must match their new native signatures, including the `mixed` return type on `fetchColumn()`.
- `fetch()` iterates the first result set. Callers that need subsequent result sets must advance an explicit PDO statement with `nextRowset()`.
- In silent PDO mode, failed reads throw `RuntimeException`. Empty results still use the normal fetch return values.
- Bind finite floats. Passing `INF`, `-INF` or `NAN` as a query parameter raises `JsonException`.
- Transaction reads use the writer connection until commit or rollback succeeds. Queries that depend on replica-specific session state must run outside that transaction.
- An explicit `modes` list replaces every default MySQL SQL mode. Omit it or pass `null` to use Larva’s defaults. Pass `[]` to disable all session SQL modes.
- `is()` and `isNot()` throw `InvalidArgumentException` for unsupported literals. Use `raw()` for other SQL predicates.
- `notInValues()` with an empty list throws `InvalidArgumentException` during translation. Omit the predicate explicitly if all rows should match.
- An insert with no source or with both VALUES and SELECT throws `InvalidArgumentException` during translation.
- Adding a condition to a cloned builder no longer changes its source. Apply shared predicates before cloning.
- UPDATE requires an explicit WHERE condition. A missing or empty condition raises `InvalidArgumentException` during translation. To update every row, use an explicit `1 = 1` predicate.
- MySQL handles returned by `getPdo()` have the concrete class `Pdo\Mysql`. Use `instanceof PDO` if your code checks for a generic PDO handle.
- String keys in raw parameter arrays are PDO placeholder names. Pass a list for positional placeholders and use distinct names for distinct bound values.
- `groupBy()` and `groupByAttributes()` expect unquoted identifiers. Move SQL expressions to `groupByExpression()` and implement this method in custom select builders. Custom translators must handle expression entries in `getGroupBy()`.
- Custom implementations of `SelectQueryBuilderInterface` must add `selectValue()`. Insert builders must add `valuesAlias()`, `onDuplicateKeyUpdate()` and `onDuplicateKeyUpdateExpression()`. Insert query implementations must expose `getValuesAlias()` and `getDuplicateKeyUpdates()`.

CHANGED:

- Return a driver-specific `Pdo\Mysql` handle from `MySqlPdoConnection::getPdo()`.
- Use readonly properties for constructor dependencies.
- Update MySQL string interpolation and use the driver-specific PDO constant.

REMOVED:

FIXED:

- Quote qualified ORDER BY and GROUP BY attributes one component at a time.
- Preserve named PDO bindings across query clauses and subqueries.
- Stream rows from the first PDO result set and release its cursor when iteration ends.
- Report failures to prepare, bind or execute statements in silent PDO mode.
- Preserve boolean and floating-point values with native and emulated prepares.
- Fix `MasterSlaveConnection::getLog()` returning the writer’s entries twice and omitting the reader’s entries.
- Use the writer for reads until a transaction successfully commits or rolls back.
- Use the inner query and its parameters when selecting from a derived table.
- Generate valid LEFT JOIN and RIGHT JOIN clauses.
- Bind each JOIN condition’s parameters once and in SQL order.
- Preserve UNION and UNION ALL semantics across multiple branches.
- Support offsets without an explicit limit.
- Translate boolean and null literals in IS predicates and reject unsupported values.
- Match no rows for an empty IN list and reject an empty NOT IN list.
- Generate INSERT … SELECT and validate that each insert has exactly one source.
- Avoid repeatedly copying parameters and rebuilding identical placeholder lists for multi-row inserts.
- Preserve WHERE and HAVING conditions on the original query when extending a clone.
- Preserve the parameters passed to setRawValues().

## 0.7.3 - 2020-06-23

ADDED:

- Support for PHP 8
- Support for PHPUnit 9

## 0.7.2 - 2019-10-04

FIXED:

- Lazy initialization of some object properties

## 0.7.1 - 2019-10-04

CHANGED:

- Improved PSR-12 conformance
- Added more type declarations

## 0.7.0 - 2019-08-21

CHANGED:

- Increased minimum PHP version requirement to 7.4 as property type declarations were added
- Updated dev dependencies
- Improved static analysis

REMOVED:

- `AbstractPdoConnection::create()`

## 0.6.0 - 2018-12-21

ADDED:

- `SelectQueryBuilderInterface::orderByAttribute` and `SelectQueryBuilderInterface::orderByExpression` methods

CHANGED:

- Require PHPUnit 7.0 minimally for running tests
- Do not use the `NO_AUTO_CREATE_USER` mode by default because it was removed in MySQL 8.0
- Apply the Woohoo Labs. Coding Standard

REMOVED:

- `SelectQueryBuilderInterface::orderBy` method

FIXED:

- Fatal error when `AbstractPdoConnection::fetch()` returns an empty result set
- Fatal error on PHP 7.1 because of incompatible declarations

## 0.5.0 - 2017-09-12

ADDED:

- Support for `TRUNCATE`
- Support for `UNION` in `SELECT` queries

CHANGED:

- Increased minimum PHP version requirement to 7.1
- Added missing type declarations
- Translator objects are loaded lazily
- SQL statements aren't pretty printed
- Updated development docker images

FIXED:

- Subqueries in `FROM` clauses will be translated properly when using the MySQL driver
- Renamed `WoohooLabs\Larva\Driver\Mysql` namespace to `WoohooLabs\Larva\Driver\MySql` to match its filesystem path
- `MasterSlaveConnection::getLastInsertedId` didn't use the `$name` parameter

## 0.4.0 - 2017-03-05

ADDED:

- `SelectQueryBuilder::selectExpressions()` and `SelectQueryBuilder::selectCount()` methods

CHANGED:

- `SelectQueryBuilder::select()` was renamed to `SelectQueryBuilder::selectColumns()`
- Connection instantiation became more straightforward

FIXED:

- `Bool` values are now casted to `int` when using prepared statements
- Return type of `SelectQueryBuilder::fetchColumn()` became `mixed` so that it can now be used to also retrieve numbers
- Adding condition groups via `ConditionBuilder::addConditionGroup()` when originally there was no condition
- Subselect statements are now translated properly when using the MySQL driver
- Columns in the `SELECT` clause are now translated properly when using the MySQL driver

## 0.3.1 - 2017-02-24

FIXED:

- Transaction handling

## 0.3.0 - 2017-02-12

ADDED:

- `SelectQueryBuilder::lockForShare()` and `SelectQueryBuilder::lockForUpdate()`
- Support for exists/any/some/all conditions

CHANGED:

- Conditions can be specified via `ConditionBuilder` instances instead of `Closure`s
- Additional conditions can now be specified via `ConditionBuilder::addConditionGroup()`

REMOVED:

- `ConditionBuilder::subselect()` method
- `MySqlConditionsTranslator` class

FIXED:

- Many conditions didn't get translated by the MySQL driver

## 0.2.0 - 2017-02-03

ADDED:

- Support for using configuration file/array for connections via the `ConnectionFactory`
- Support for master/slave connections
- Possibility to retrieve the connection from query builders
- Support for locking in `SELECT` statement
- `selectExpression()` and `selectColumn()` to `SelectQueryBuilder` to make it easier to build `SELECT` expressions

CHANGED:

- Renamed `SelectQueryBuilder::fields()` to `SelectQueryBuilder::select()`

FIXED:

- `MySqlPdoConnection` doesn't expect the `$driver` constructor parameter anymore
- Parentheses are added when using the `ON` clause with the MySQL driver
- Backtick `JOIN` aliases when using the MySQL driver

## 0.1.0 - 2017-01-29

- Initial release
