# Design

## Context

- See [proposal.md](proposal.md) for motivation and scope.
- The three command capability specs remain unchanged and authoritative;
  internal PHP contracts are not spec behavior. Only `extension-package`
  changes, for the minimum TYPO3 version.
- The former services read TYPO3's Context date aspect. Replacing it with an
  advancing wall clock would change the timestamps used by long-running calls.

## Goals / Non-Goals

- **Goals:** application operations depend on their outbound interfaces and
  PSR contracts; commands consume concrete services and immutable results.
- **Non-Goals:** no aggregate lifecycle or domain entity is introduced for
  arbitrary SQL rows or Scheduler tasks; infrastructure remains replaceable
  without adding interfaces to pure calculations or application services.

## Decisions

### Component structure and ownership

- Application services are concrete final classes. Each exposes `execute()`
  for its existing operation; supporting types live in its component.
- Move `DeleteMode` to `Database/Enum`: `architecture.md` defines no
  top-level `Enum` location. Its three modes need a finite branch, not
  independently registered strategies.
- Use one store interface per detection workflow. Each owns reset, selection
  and marking operations consumed by that workflow, without a generic CRUD
  repository or a fabricated Scheduler entity.
- Name stores and their adapters after Scheduler tasks:
  `TaskFailureDetectionStoreInterface` / `DatabaseTaskFailureDetectionStore`
  and the freeze equivalents; the writer is `DatabaseRecordWriter`. The
  `Database` prefix states the adapter technology (`naming.md`) without
  suggesting a query builder class; the rule examples use the same prefix.
- Result entries carry business data only: `FailedTask` for failures and the
  selected `RunningTask` for freezes. Subjects and text layout belong to
  `Mail`, so wording changes do not touch application services.
- `NotificationTextRenderer` isolates plain-text formatting for unit tests;
  the mail adapters only construct and send the framework message.

```text
Classes/
├── Command/
│   ├── DeleteFromDatabaseCommand.php
│   ├── TaskFailDetectionCommand.php
│   └── TaskFreezeDetectionCommand.php
├── Database/
│   ├── Dto/
│   │   ├── DeletionRequest.php
│   │   └── DeletionResult.php
│   ├── Enum/DeleteMode.php
│   ├── Exception/
│   │   ├── DeletionFieldUnavailableException.php
│   │   └── RecordWriteFailedException.php
│   └── Service/
│       ├── RecordDeletionService.php
│       ├── RecordWriterInterface.php
│       └── DeletionFieldProviderInterface.php
├── Scheduler/
│   ├── Dto/
│   │   ├── FailureDetectionRequest.php
│   │   ├── FreezeDetectionRequest.php
│   │   ├── FailedTask.php
│   │   ├── RunningTask.php
│   │   └── DetectionResult.php
│   ├── Exception/
│   │   ├── DetectionStoreFailedException.php
│   │   └── NotificationDeliveryFailedException.php
│   └── Service/
│       ├── FailureDetectionService.php
│       ├── FreezeDetectionService.php
│       ├── TaskFailureDetectionStoreInterface.php
│       ├── TaskFreezeDetectionStoreInterface.php
│       ├── FailureNotificationSenderInterface.php
│       └── FreezeNotificationSenderInterface.php
├── Persistence/
│   ├── DatabaseRecordWriter.php
│   ├── DatabaseTaskFailureDetectionStore.php
│   ├── DatabaseTaskFreezeDetectionStore.php
│   ├── TaskRowMapper.php
│   └── StoredFailureDecoder.php
├── Configuration/TcaDeletionFieldProvider.php
├── Console/ExceptionChainRenderer.php
└── Mail/
    ├── MailerFailureNotificationSender.php
    ├── MailerFreezeNotificationSender.php
    └── NotificationTextRenderer.php
```

### Input and result objects

- All DTOs are `final readonly`, use private typed constructor properties and
  expose getters. They have no static factories or service dependencies.
- Each command bundles its validated arguments and options in one input DTO.
  The application service accepts only that DTO in `execute()`; Symfony input
  objects never cross this boundary.
- `Database/Dto/DeletionRequest` groups `string $table`, `string $where`,
  `?string $connectionName = null` and `DeleteMode $mode = DeleteMode::Soft`.
  It exposes `getTable()`, `getWhere()`, `getConnectionName()` and `getMode()`.
- `Scheduler/Dto/FailureDetectionRequest` groups `string $receiver` and
  `int $rememberAfter = 3600`, exposed through their getters.
- `Scheduler/Dto/FreezeDetectionRequest` groups `string $receiver`,
  `int $threshold = 90` and `int $rememberAfter = 3600`, with getters.
- Input validation and CLI type conversion stay in the commands. Input DTOs
  carry the resulting values without further normalization. Related command
  parameters form one request; individual fields do not get wrapper classes.
- `DeletionResult` carries `int $affectedRows` with `getAffectedRows()`, even
  though it currently contains only one value: result objects are an explicit
  requirement for application service outputs.
- `FailedTask` groups `int $uid`, `string $identifier` and `string $message`.
  The failure store returns these entries after row mapping and error decoding.
- `RunningTask` groups `int $uid`, `string $identifier` and `int $lastStart`;
  `getElapsedSecondsAt()` derives the runtime. The freeze store returns these
  entries after applying its selection rules.
- `DetectionResult` is covariant over `FailedTask|RunningTask` and carries
  `int $timestamp` and `list<TTask> $tasks`.
  `getTimestamp()` and `getTasks()` expose them; `getDetectedTaskCount()`
  and `getTaskUids()` derive the count and UID list from the entries. There is
  no independent count or UID collection that could disagree with the mail.
- Both detection services create this same result type. Each passes the exact
  result instance to the notification sender and returns it to its command
  only after marking succeeds. An empty selection returns an empty result.
- The result describes the selected findings, not a mutable delivery status.
  Errors propagate as exceptions; no partial success result is returned.
- Preserve existing input types and defaults in the request constructors.
  Each request owns named default constants reused by its constructor and
  command definition; detection workflows keep their defaults independent.
  Outbound interfaces continue to accept the scalar values their operations
  need; no command request DTO is passed through to persistence or mail.
- Outbound mechanisms retain natural return types: counts for database writes,
  strings for TCA fields, lists of read DTOs for queries and `void` for mail
  and marker updates. The application service wraps its completed outcome.

### Deletion workflow

- `RecordDeletionService` depends on `RecordWriterInterface` and
  `DeletionFieldProviderInterface`.
- For `hard`, call `deleteRecords(table, where, connectionName)` without a TCA
  lookup. Otherwise resolve the disabled or delete field through separate
  provider methods and call `setFlag(table, where, field, connectionName)`.
  Both writer operations return affected rows, wrapped in `DeletionResult`.
- Mode selection belongs in the application service. The TCA adapter translates
  the requested field lookup through `TcaSchemaFactory` and its capabilities;
  the writer only performs the requested operation.
- Keep connection resolution inside the writer: a null override uses table
  mapping, any explicit name uses only that connection. Resolve usable TCA
  before a flag write; missing configuration raises the typed field exception.
- Keep the raw predicate untouched and state query restrictions explicitly.
  Flag values use named integer parameters; `hard` uses `executeStatement()`
  for DELETE, flag modes use it for UPDATE. No DataHandler behavior is added.

### Detection workflow and notification reuse

- Each service depends on its own store, its own notification sender
  interface and `Psr\Clock\ClockInterface`. Read the clock once per execution.
- Each store exposes `resetMarkers(int $cutoff): void` and
  `markNotified(list<int> $uids, int $timestamp): void`. Failure selection is
  `findFailedTasks(): list<FailedTask>`; freeze selection is
  `findFrozenTasks(int $cutoff): list<RunningTask>`.
- Compute cutoffs as scalars in the service. Store names and docblocks state
  their precise predicates from the existing capability specs. Selection is a
  query; reset and mark methods explicitly identify their side effects.
- Freeze detection passes the selected running tasks unchanged and the scalar
  threshold to its sender. The renderer preserves the message format
  `Last start: %d; elapsed: %d seconds; threshold: %d seconds.`
- The workflow is visible in the application service:

```text
clock.now() → capture timestamp → reset markers → select tasks
    → construct DetectionResult
    → empty: return result
    → sendFailureNotification(receiver, result)
      or sendFreezeNotification(receiver, result, threshold)
    → markNotified(result.getTaskUids(), result.getTimestamp())
    → return the same result
```

- Mail failure skips marking; marking failure prevents a successful return.
  The command prints the count from the returned result, using its current
  success message. Finding tasks remains a successful check.
- Split the sender per detection workflow (interface segregation); each mail
  adapter implements one interface and owns its existing subject. Senders do
  not select tasks, suppress empty results or update markers.
- The two adapters repeat only the five-line mail send and exception
  translation; per `code-design.md` this second occurrence is not extracted.
- `NotificationTextRenderer` formats the result entries using the existing
  UID/identifier/message layout and preserves multiline content. The sender
  uses TYPO3's `MailerInterface` and leaves sender/transport configuration to
  TYPO3, as today.
- **Precedence decision:** the existing detection specs require mail acceptance
  before marking. They override the general persist-before-notification rule
  in `code-design.md` under `overview.md`'s precedence order. A pre-mail marker
  write, outbox, transaction or lock would alter the agreed behavior.

### Persistence, mapping and failure decoding

- Every persistence adapter uses TYPO3 `ConnectionPool` and `QueryBuilder`.
  Each detection query uses the table-mapped `tx_scheduler_task` connection.
  Remove default restrictions explicitly; use only the predicates in the
  existing specs, including strict `<` cutoffs and disabled-task differences.
- Parameterize values with explicit `Connection::PARAM_*` types, including
  empty strings, zero markers, cutoffs and UID lists. Preserve selected columns
  and UPDATE/SELECT execution types; do not load complete task rows.
- Keep `Connection::PARAM_INT_ARRAY`, a supported alias in the installed core.
  Exclude automatic constant renaming in the two detection adapters and their
  query tests: the configured Rector migration would otherwise replace this
  required spelling with `ArrayParameterType::INTEGER`.
- `TaskRowMapper` provides `toFailedTask()` and `toRunningTask()` with typed
  row shapes documented at the database edge. It converts database types,
  trims identifiers and supplies `Unknown task` for unusable identifiers.
  Database row arrays do not enter application services or mail code.
- `StoredFailureDecoder` extracts a nonblank string `message` from JSON or
  PHP-serialized structures, without trimming the returned message. Invalid
  data or missing/unusable messages return the original stored string.
- Use PHP's decoder with `allowed_classes: false`. Convert only unserialize
  diagnostics locally into a caught `ErrorException`; restore the previous
  error handler in `finally`. Do not suppress errors with `@`, catch unrelated
  exceptions or implement a custom serialization parser. Keep raw fallback
  behavior for malformed and object-bearing data.
- Do not depend on TYPO3's internal deserialization service merely to hide
  suppressed warnings; native decoding already provides the needed mechanism.

### Clock, dependency injection and declared packages

- Wire TYPO3's `TYPO3\CMS\Core\Clock\RequestClock` explicitly to the two
  detector `$clock` arguments; no own clock adapter (`change-scope.md`: reuse
  core APIs). Do not replace TYPO3's global `ClockInterface` binding, which
  resolves to the advancing `SystemClock`.
- `RequestClock` is frozen at `$GLOBALS['EXEC_TIME']`. `CommandApplication`
  sets the Context date aspect from the same value, so CLI and Scheduler runs
  keep their former timestamps. Only programmatic Context date overrides are
  no longer observed; neither the extension nor a CLI run sets one.
- **Minimum version:** `RequestClock` and `SystemClock` first ship in TYPO3
  14.3.6 (absent from tags v14.3.0 to v14.3.5). Core and scheduler therefore
  require `^14.3.6` in `composer.json` and `14.3.6-14.99.99` in
  `ext_emconf.php`. A container built with the extension's `Services.yaml`
  and the synthetic early `RequestClock` resolves it for both detectors.
  Services only see the PSR interface and scalar timestamps.
- Add explicit aliases for all six extension-owned outbound interfaces.
  Register services as private and shared with constructor injection; exclude
  DTOs, enums and exceptions from service discovery. No service locator or
  manual construction of extension services in production code.
- PHPMD permits the PSR-20 method name `now` through its short-name exception
  list; extension-owned notification methods use `send*Notification`.
- Direct dependencies planned for `composer.json`: `psr/clock: ^1.0`,
  `psr/log: ^3.0` and `doctrine/dbal: ^4.0`. Installed versions are 1.0.0,
  3.0.2 and 4.4.5. PSR-3 supports command error logging; DBAL supplies typed
  vendor exceptions in persistence adapters and database test contracts.
- These packages are already installed transitively. Declare direct use
  explicitly rather than relying on TYPO3's dependency graph. Obtain explicit
  approval before editing Composer requirements, as `change-scope.md` requires;
  no additional external service or package installation is proposed.

### Errors and command boundaries

- Adapters translate failures to the exceptions shown in the tree. Exception
  constructors take operation/table/UID context and a previous exception where
  available, build safe messages and use distinct timestamp codes.
- Catch DBAL exceptions and relevant TYPO3 connection/TCA exceptions at the
  narrow adapter call that can throw them; translate mail construction and
  transport failures at the mail boundary. Never wrap an entire workflow in a
  generic catch, or expose SQL predicates, recipients or credentials in a new
  exception message. Retain the original cause as `previous`.
- Mail adapters also translate TYPO3 Mbox transport runtime and locking
  exceptions to `NotificationDeliveryFailedException`. Keep text rendering
  outside the catch boundary for message construction and delivery.
- Application services do not log or catch these failures: neither workflow
  defines recovery beyond malformed stored-failure decoding.
- Commands catch their declared application exceptions, log once through an
  injected PSR-3 logger and render an error with a nonzero exit. Symfony handles
  unexpected exceptions. Keep delivery input validation in the commands and
  use Symfony's input exception types for invalid arguments and options.
- Exception messages stay free of vendor text (`error-handling.md`). For
  diagnosis, `Console/ExceptionChainRenderer` appends each previous
  exception's class and message; commands print this text and log it as the
  `{reason}` placeholder next to the `exception` context. Console and log may
  therefore show vendor details; the user accepted this on 2026-12-01. The
  renderer is shared because all three commands need the same text.
- Preserve command registration, option spelling, defaults, required-value
  modes and success strings. Commands call exactly one application operation
  and read the appropriate result getter; they never reference adapters.

### Unit-test allocation

- Mirror the component paths in `Tests/Unit`; place handwritten outbound fakes
  and a fixed PSR clock in `Tests/Unit/Fixture`. Use real final services, DTOs
  and mappers. Use plain PHPUnit tests except where TYPO3 globals need cleanup.
- Service tests verify mode dispatch, result counts, exact result reuse by
  sender and caller, one clock read, call ordering, empty results and failure
  propagation. Check that mail failure prevents marking and marker failure
  prevents returning a success result.
- Adapter query tests double `ConnectionPool`, `QueryBuilder` and
  `ExpressionBuilder`; assert tables, fields, all predicates, parameter values
  and types, restriction removal and statement types without executing SQL.
  Cover named connections, raw predicates, strict boundaries, marker reset
  independence and absence of additional selection filters.
- Keep each selection query's complete expectations visible in one test. These
  two test methods span 31 and 33 lines including signatures and braces; their
  cohesive query contract justifies exceeding the preferred method length.
- Mapper/decoder tests cover numeric database strings, identifier fallback,
  JSON/serialized messages, multiline text, unusable structures and malformed
  input. Verify the prior error handler is restored on successful and failed
  decoding and serialized objects are not instantiated.
- Pure renderer tests check the exact existing text layout; adapter exception
  tests check translation and preserved causes. Do not test delivery through
  the real mailer, database or a TYPO3 bootstrap.
- Command tests use `CommandTester` with real services built from fakes.
  Verify input rejection before outbound calls, defaults, explicit values,
  unchanged success output and nonzero errors with one log entry. Use
  `ApplicationTester` only where Symfony itself handles an exception.
- Detection command error cases live in `*CommandErrorTest`: one merged class
  exceeds PHPMD's coupling limit of 14, which is not relaxed for tests.
- Exercise all three input DTOs through real services and commands. Verify
  unchanged predicates, nullable and literal-null connections, mode dispatch,
  recipients, reminder cutoffs and threshold-derived notification text.
- Replace the old inheritance-based SQL fixtures with focused fakes and query
  doubles. Tests use instance assertions and explicit data-provider cases,
  without loops, conditional assertions or mocking final classes.

## Risks / Trade-offs

- Internal PHP consumers may use old service names or integer results → search
  local references and document the new service/result API in README; do not
  add compatibility wrappers without a concrete downstream requirement.
- Mail accepted before a marker write fails can lead to duplicate reminders →
  preserve the specified failure exit and retry semantics; do not promise
  exactly-once delivery as part of this refactor.
- Unit tests cannot demonstrate actual transport or SQL-engine behavior →
  preserve the current TYPO3 APIs and query contracts; review DI aliases and
  message construction alongside the focused unit checks.
- Composer declarations need separate approval → keep the exact package list
  above reviewable and resolve approval before dependency edits during apply.

## Migration Plan

- Implement deletion, failure detection and freeze detection as successive
  slices, keeping their focused unit tests and command wiring with each slice.
- Remove old service classes and obsolete fixtures once all callers migrate;
  document the internal API in README outside the command sections.
- Run `composer lint` and `composer test`, then review the final diff against
  the unchanged capability specs and the development rules.
- Deploy code and container configuration together and rebuild the TYPO3
  container through the normal deployment process. Both existing marker
  columns and their values remain usable; no SQL/data migration is needed.
- Roll back code and container configuration together. Existing notification
  timestamps remain valid for the previous implementation.
