# Proposal

## Problem/Goal

- Port the [mklib freeze detector](https://raw.githubusercontent.com/DMKEBUSINESSGMBH/typo3-mklib/refs/heads/13.4/scheduler/class.tx_mklib_scheduler_SchedulerTaskFreezeDetection.php) to TYPO3 14.
- Notify developers about apparently stalled Scheduler tasks, especially imports, while retaining existing reminder timestamps.
- Evaluate elapsed time from the latest task start, as explicitly requested; a new parallel start postpones detection for that task.

## Planned Scope

- New capability `scheduler-task-freeze-detection`: `mklowlevel:taskFreezeDetection`, available through CLI and native Scheduler command scheduling.
- Required `receiver` email argument; `--threshold` in whole seconds, default `90`, minimum `10`; `--rememberAfter` in whole seconds, default `3600`, minimum `0`.
- Preserve the legacy reset, selection, collective notification and timestamp-update sequence using `serialized_executions`, `lastexecution_time` and `freezedetected`.
- Include disabled tasks still marked as running; apply no self-exclusion, matching the existing failure detector's approach.
- Retain `tx_scheduler_task.freezedetected` and its values; declare the compatible column for fresh installations without a data migration.
- Send one technical plain-text email containing each selected task's UID, identifier, latest start timestamp and elapsed seconds, plus the configured threshold.
- Reuse existing notification delivery and runtime dependencies; separate console validation from freeze detection and database access.
- Add critical-logic tests, concise README argument/option tables and package-local verification.
- Existing capability contracts, including `scheduler-task-failure-detection`, remain unchanged.

## Out-of-Scope

- Evaluating the oldest parallel execution, per-execution monitoring or task-specific thresholds.
- Process probes, heartbeats, restarting tasks, clearing running markers or changing schedules.
- Self-exclusion by task UID, command name or task class.
- Migration of legacy Scheduler task configurations or stored reminder timestamps.
- Custom Scheduler forms, JavaScript, HTML emails, additional mail locks or a generic monitoring framework.
