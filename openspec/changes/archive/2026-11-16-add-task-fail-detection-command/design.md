# Design

## Command API and dependencies

- Register `Classes/Command/TaskFailDetectionCommand.php` through `#[AsCommand]` and the existing service autoconfiguration.
- API: `mklowlevel:taskFailDetection <receiver> [--remember-after=3600]`; use a required argument instead of a backend-user email default, which is unavailable on CLI.
- Validate one email address and a nonnegative integer interval before invoking detection; accept `0`, reject fractional, negative and overflowing values.
- Require `typo3/cms-scheduler:^14.0` and directly used `symfony/mailer:^7.4` / `symfony/mime:^7.4`; align the Scheduler dependency in `ext_emconf.php`.

## Service boundaries

- Inject `TaskFailDetectionService` into the command; keep console validation, output and exit handling in the command.
- Inject TYPO3 `ConnectionPool`, `Context` and `SchedulerTaskNotificationService` into detection; read one timestamp per invocation.
- Keep database decisions and reminder orchestration in the detection service; no repository interface, abstract detector or strategy registry is needed for this single use case.
- Let the notification service accept a recipient, subject and normalized task entries containing UID, identifier and message; build one text email and use the injected TYPO3 `MailerInterface`.
- Keep delivery independent of failure selection so a later freeze detector can supply its own task messages without inheritance or a new mail implementation.

## Database compatibility and selection

- Declare only `faildetected int(11) unsigned DEFAULT '0' NOT NULL` on `tx_scheduler_task` in `ext_tables.sql`, matching the legacy extension; do not register an update wizard or rewrite existing values.
- Resolve `getConnectionForTable('tx_scheduler_task')` once and create all query builders from that connection.
- Remove implicit TCA query restrictions and explicitly apply the legacy predicates; TYPO3 14 now has TCA for this table, while the original detector queries without enable-field filtering.
- Reset markers with `faildetected < now - rememberAfter`; then select `uid`, `tasktype` and `lastexecution_failure` using the three specified failure predicates.
- Resolve the identifier from `tasktype`, falling back to an unknown label and UID; do not deserialize stored task objects.
- Send the selected snapshot, then update only its UIDs to `faildetected = now`; bind values and UID lists through the database API.

## Failure details and delivery

- Decode PHP-serialized failure arrays with object creation disabled; also accept JSON failure structures supported by the Scheduler repository.
- Use a nonblank string `message` from a decoded array; otherwise preserve the raw stored value, including multiline text.
- Use a fixed technical subject identifying `mklowlevel:taskFailDetection`; render entries as text without Fluid, HTML or translated templates.
- Rely on TYPO3's configured transport and system sender; do not add a sender option or a notification lock.
- Propagate database and mail exceptions; a detected task is a finding, not a command execution failure.

## Delivery trade-offs

- Preserve the legacy send-then-mark order without a database transaction around network I/O; a marker-write failure after accepted mail can cause a repeat notification.
- Preserve the legacy lack of a concurrency lock; parallel detector invocations can notify twice.
- Treat successful transport submission as accepted delivery; remote mailbox receipt is outside the command's control.
- Existing marker state is shared by recipients and detector instances; no recipient-specific tracking table is introduced.
