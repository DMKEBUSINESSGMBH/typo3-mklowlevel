# Tasks

## 1. Legacy freeze-marker compatibility

- [x] 1.1 Add the compatible `freezedetected` column alongside `faildetected`, verified by an isolated schema comparison for fresh and existing columns without database writes or data conversion.

## 2. Freeze detection and shared notification delivery

- [x] 2.1 Implement mapped-connection marker reset with one time snapshot, verified by query tests for the empty-execution OR condition, strict reminder boundary and unchanged legacy null handling.
- [x] 2.2 Implement latest-start selection, verified by critical tests for the threshold boundary, a recent parallel start, disabled tasks and absence of self-exclusion or implicit filters.
- [x] 2.3 Compose UID, identifier and timing entries for the existing notification service, verified by a captured plain-text mail including latest start, elapsed seconds, threshold and unknown-identifier fallback.
- [x] 2.4 Implement reset-select-notify-mark orchestration, verified by tests for empty results, accepted mail, transport failure and updates limited to the reported UIDs and `freezedetected` field.

## 3. Console and native Scheduler integration

- [x] 3.1 Implement the prefixed command with `receiver`, `--threshold` and `--rememberAfter`, verified by command tests for defaults, minimum threshold, zero reminders and invalid input before database access.
- [x] 3.2 Implement selected-count reporting and error propagation, verified by command tests for zero findings, positive findings and unsuccessful database or mail execution.
- [x] 3.3 Add only a short command description and Arguments/Options tables to README, preserving existing sections and checking names, defaults and required values against rendered command help.
- [x] 3.4 Verify command discovery and native Scheduler parameter round trips for default, explicit and zero intervals in an isolated bootstrap without custom forms, persisted tasks or live email.

## 4. Integrated verification

- [x] 4.1 Run package-local lint, quality checks, strict Composer validation and platform checks on PHP 8.2, recording results and any environment limits.
- [x] 4.2 Report production-code coverage against the 80% target using `composer test:coverage`, prioritizing the critical behavior tests.

## Verification results (2026-11-17)

- PHP 8.2.35; package-local TYPO3 14.3.11.
- `composer lint`, `composer test`, `composer validate --strict` and `composer check-platform-reqs`: passed; 76 tests, 359 assertions.
- `composer test:coverage`: passed; production-line coverage 100% (244/244), exceeding the 80% target.
- Normal/risky PHP CS Fixer, PHPCS line length, PHPMD, PHPStan, PHPUnit, Rector, Parallel Lint and TYPO3 YAML lint: passed. Composer QA workers required execution outside the sandbox for local sockets.
- Existing notification-test expectations were aligned with the already implemented bullet-list mail format; existing notification production code remains unchanged.
- Real TYPO3 schema parser/comparator verified fresh columns and unchanged legacy column definitions without database writes.
- Real TYPO3 queries on isolated in-memory SQLite verified strict timing boundaries, latest parallel starts, disabled/deleted rows, legacy nulls, reminder suppression/reset and unchanged task state; all mail was captured in memory.
- Native command discovery, rendered help and Scheduler parameter round trips passed for defaults, `300`/`7200` and `10`/`0`. The standalone checkout has no Default database configuration; the verification bootstrap supplied an in-memory SQLite configuration within its own process. No site configuration was changed, tasks persisted or live email sent.
