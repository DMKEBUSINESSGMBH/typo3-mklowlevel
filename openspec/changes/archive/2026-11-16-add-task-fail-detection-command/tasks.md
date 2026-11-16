# Tasks

- Coverage target: 80%; prioritize critical behavior.

## 1. Dependencies and schema compatibility

- [x] 1.1 Add compatible Scheduler and directly used Symfony mail dependencies with matching extension metadata, verified by Composer validation and dependency resolution.
- [x] 1.2 Declare the legacy `faildetected` column in `ext_tables.sql`, verified by an isolated schema comparison for fresh and existing columns without data conversion.
- [x] 1.3 Document the Scheduler prerequisite and retained notification state in concise README bullets, checked against package metadata and the schema declaration.

## 2. Shared plain-text notification delivery

- [x] 2.1 Implement the injectable task notification service, verified by a focused test capturing one plain-text email with all supplied task entries.
- [x] 2.2 Document system mail configuration and technical notification contents in README, checked against the selected TYPO3 mail API.

## 3. Failure detection and reminder state

- [x] 3.1 Implement mapped-connection reset and exact failure selection, verified by query tests covering the strict reminder boundary and inclusion of detector tasks.
- [x] 3.2 Resolve task identifiers and readable stored errors, verified by focused tests for structured messages and raw-value fallback without task-object deserialization.
- [x] 3.3 Implement reset-select-send-mark orchestration, verified by critical tests for empty results, accepted mail, transport failure and selected-UID updates.
- [x] 3.4 Document reminder timing and unchanged execution-failure state in README, checked against the detection contract.

## 4. Console and native Scheduler integration

- [x] 4.1 Implement the prefixed command API and result reporting, verified by command tests for defaults, invalid input, zero findings and execution errors.
- [x] 4.2 Document runnable command examples and option defaults in README, verified against rendered command help.
- [x] 4.3 Verify command discovery and native Scheduler parameter round trips in an isolated bootstrap without custom forms, persisted tasks or live email delivery.

## 5. Integrated verification

- [x] 5.1 Run package-local lint, quality checks, strict Composer validation and platform checks on PHP 8.2, recording any environment limits.
- [x] 5.2 Report production-code coverage against the current project target using the optional coverage command, prioritizing the critical behavior tests.
