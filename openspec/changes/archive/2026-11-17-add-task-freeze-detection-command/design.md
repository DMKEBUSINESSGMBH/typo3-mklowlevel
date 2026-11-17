# Design

## Command API

- Register `Classes/Command/TaskFreezeDetectionCommand.php` through `#[AsCommand]` and existing service autoconfiguration.
- API: `mklowlevel:taskFreezeDetection <receiver> [--threshold=90] [--rememberAfter=3600]`.
- Keep `rememberAfter` casing as requested; leave the failure detector's existing `--remember-after` API unchanged.
- Take defaults `90` and `3600` from the legacy `SchedulerTaskFreezeDetectionFieldProvider`; validate one email address and integer ranges before invoking detection, rejecting overflow.
- Use standard Scheduler command parameters; do not introduce backend form or service wiring beyond the existing autoconfiguration.

## Service boundaries

- Inject `TaskFreezeDetectionService` into the command; keep input validation, selected-count output and console exit handling in the command.
- Inject `ConnectionPool`, `Context` and the existing `SchedulerTaskNotificationService` into detection, following the failure detector's service boundaries.
- Reuse `SchedulerTaskNotificationService::notify()` with normalized `uid`, `identifier` and `message` entries and a freeze-specific technical subject.
- Keep the new detector concrete; a shared abstract detector, repository hierarchy or strategy registry would add structure without a current need.
- Use current dependencies; no Composer or extension-metadata dependency changes are needed.

## Database and timing decisions

- Extend `ext_tables.sql` with `freezedetected int(11) unsigned DEFAULT '0' NOT NULL`, exactly matching the legacy column; retain the existing `faildetected` declaration and both columns' values.
- Resolve the connection for `tx_scheduler_task` once and read one timestamp from `Context` per invocation; derive both cutoffs and notification timestamps from that snapshot.
- Run reset, selection, notification and selected-UID marking in that order. Use typed bound values and an integer UID-list parameter.
- Test `LENGTH(serialized_executions)` through the database query API; the column is a nullable blob, so preserve the legacy SQL null behavior rather than normalizing it or decoding its payload.
- Remove implicit TCA restrictions for selection and apply only the freeze predicates. In particular, do not copy the failure detector's `disable = 0` predicate.
- Use `lastexecution_time` directly. TYPO3 14.3.11's Scheduler repository updates it at every start, including parallel starts; decoding the execution list and choosing its oldest entry would violate the chosen behavior.
- Omit the legacy `taskUid` exclusion, consistent with the existing failure command and the explored scope; execution does not require access to a Scheduler task instance.
- Resolve identifiers from `tasktype` with an `Unknown task` fallback, retaining UID; do not deserialize stored task objects.

## Notification decisions

- Compose each entry's message from the latest start as a Unix timestamp, elapsed seconds at the run's snapshot, and the threshold in seconds; reuse the existing plain-text formatter and TYPO3 mailer.
- Propagate database and mail exceptions; completed findings are successful checks, matching the failure command's exit semantics.
- Accept mail before marking the selected UID snapshot; do not wrap network I/O in a database transaction or introduce a concurrency lock.
- Preserve task-level reminder state shared by recipients and detector instances; a marker-write error after accepted mail or concurrent invocations can produce repeat mail, as with the existing detector.
- Use normal extension schema setup for the compatible column; no update wizard, data rewrite or migration of legacy Scheduler task configurations is necessary.
