# Proposal

## Problem/Goal

- Port the [mklib failure detector](https://github.com/DMKEBUSINESSGMBH/typo3-mklib/blob/13.4/scheduler/class.tx_mklib_scheduler_SchedulerTaskFailDetection.php) to a TYPO3 14 console command.
- Notify developers about failed Scheduler tasks while preserving existing notification timestamps.

## Planned Scope

- New capability `scheduler-task-failure-detection`: `mklowlevel:taskFailDetection`, available through CLI and native Scheduler scheduling.
- Required `receiver` email argument and optional `--remember-after` interval in seconds, default `3600`.
- Preserve the legacy reset, selection, collective notification and timestamp-update sequence; omit self-exclusion as requested.
- Reuse `tx_scheduler_task.faildetected` with its existing integer timestamp definition and values; declare the column for fresh installations without a data migration.
- Send one technical plain-text email per nonempty result, listing task UID, task identifier and the error from `lastexecution_failure`.
- Use TYPO3 14 task identifiers and mail transport; add compatible Scheduler and directly used Symfony mail dependencies without requiring `mklib` or `rn_base`.
- Separate command input/output, detection/database access and notification delivery; keep notification delivery usable by the later freeze detector.
- Add focused critical-logic tests, concise README usage and package-local verification.

## Out-of-Scope

- `TaskFreezeDetection`, runtime thresholds and `freezedetected` changes.
- Self-exclusion by task UID, command name or task class.
- Restarting, disabling or repairing failed tasks; clearing their execution failures.
- Migration of legacy Scheduler task configurations or stored notification timestamps.
- Custom Scheduler forms, JavaScript, HTML emails and additional notification throttling.
- A generic monitoring framework or changes to existing quality-tool requirements.
