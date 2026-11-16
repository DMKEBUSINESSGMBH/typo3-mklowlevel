# Design

## Command API

- Register `Classes/Command/DeleteFromDatabaseCommand.php` with `#[AsCommand('mklowlevel:deleteFromDatabase')]` and existing service autoconfiguration.
- Declare a compatible direct `symfony/console` dependency.
- Use value-required options with native `null`/`soft` defaults and a string-backed mode enum.
- Validate blank inputs, empty explicit connection names and unknown modes before writing; preserve valid SQL predicate text.

## Service boundary

- Inject `DeleteFromDatabaseService` into the command; keep input/output and exception presentation in the console layer.
- Inject `ConnectionPool` and `TcaSchemaFactory` into the service; accept table, predicate, nullable connection name and mode, returning the affected-row count.
- Use constructor injection and isolated collaborators rather than a service locator, common command base or per-mode strategy hierarchy.

## Database access

- Select `getConnectionForTable($table)` only when the connection name is strictly `null`; otherwise call `getConnectionByName()` without fallback.
- Create the query builder from that selected connection so explicit overrides survive query construction.
- Resolve `RestrictionDisabledField` and `SoftDelete` schema capabilities for update modes; reject unusable field configuration before SQL.
- Skip TCA access for hard deletion.
- Execute one UPDATE or DELETE; quote identifiers, bind flag value `1` as an integer and pass the predicate as a SQL expression without extra filters or preselection.
- Propagate configuration/SQL exceptions through standard console handling; report zero affected rows as success.
- Test connection and TCA decisions with doubles or in-memory schemas; keep real database persistence outside unit tests.
