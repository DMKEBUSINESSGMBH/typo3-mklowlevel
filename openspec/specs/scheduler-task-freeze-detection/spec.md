# scheduler-task-freeze-detection Specification

## Purpose

Notify developers about apparently frozen Scheduler tasks using their latest start time while preserving existing reminder timestamps.

## Requirements

### Requirement: Freeze-detection command inputs

`mklowlevel:taskFreezeDetection` SHALL require one valid email address as `receiver`. `--threshold` SHALL accept an integer of at least `10` seconds, defaulting to `90`. `--rememberAfter` SHALL accept a nonnegative integer in seconds, defaulting to `3600`. Both options SHALL require a value when supplied; invalid input MUST fail before database access or mail delivery.

#### Scenario: Default intervals

- **WHEN** `mklowlevel:taskFreezeDetection developer@example.org` runs
- **THEN** it uses that recipient, a 90-second threshold and a 3600-second reminder interval

#### Scenario: Minimum threshold and zero reminder interval

- **WHEN** the command receives `--threshold=10 --rememberAfter=0` with a valid receiver
- **THEN** it accepts both values and uses strict timestamp comparisons

#### Scenario: Invalid receiver

- **WHEN** the receiver is missing, invalid or contains several email addresses
- **THEN** the command fails before database access or mail delivery

#### Scenario: Invalid interval

- **WHEN** the threshold is below `10`, the reminder interval is negative, or either option is blank, fractional, nonnumeric, overflowing or supplied without a value
- **THEN** the command fails before database access or mail delivery

### Requirement: Native Scheduler availability

The command SHALL be available as a native Scheduler command task with `receiver`, `threshold` and `rememberAfter` configurable through standard command parameters.

#### Scenario: Scheduling the freeze detector

- **WHEN** an administrator configures the command as a Scheduler task
- **THEN** the native form accepts and retains the recipient and both intervals without an extension-specific form

### Requirement: Existing freeze-marker compatibility

The extension SHALL retain `tx_scheduler_task.freezedetected` as a nonnullable unsigned integer Unix timestamp with default `0`. Existing values MUST remain usable without data conversion; fresh installations SHALL receive the compatible column.

#### Scenario: Replacing the legacy detector

- **GIVEN** a running task has a recent nonzero `freezedetected` value written by `mklib`
- **WHEN** the new detector runs before that marker expires
- **THEN** the value suppresses another notification for that task

#### Scenario: Fresh installation

- **WHEN** the extension's schema is applied without an existing legacy freeze-marker column
- **THEN** `tx_scheduler_task.freezedetected` is created with the compatible type and default

### Requirement: Freeze-marker reset

Before selection, the detector SHALL set `freezedetected` to `0` on every row satisfying `LENGTH(serialized_executions) = 0 OR freezedetected < now - rememberAfter`. The reset MUST apply independently of task enabled state, age or detector identity.

#### Scenario: Task no longer marked as running

- **GIVEN** a task's `serialized_executions` is empty and its reminder timestamp is still recent
- **WHEN** the detector runs
- **THEN** it resets that task's `freezedetected` to `0`

#### Scenario: Expired reminder

- **GIVEN** the interval is `3600` and a marker is 3601 seconds old
- **WHEN** the detector runs
- **THEN** it resets that marker before selecting tasks

#### Scenario: Exact reminder boundary

- **GIVEN** a task is marked as running and its nonzero marker is exactly `rememberAfter` seconds old
- **WHEN** the detector runs
- **THEN** it retains that marker and sends no reminder for that task

#### Scenario: Zero reminder interval

- **GIVEN** `rememberAfter` is `0` and a running task remains eligible by its latest start time
- **WHEN** the detector runs later than that task's stored notification timestamp
- **THEN** it resets the marker and includes the task in the next report

### Requirement: Latest-start freeze selection

The detector SHALL select rows satisfying `LENGTH(serialized_executions) > 0`, `freezedetected = 0` and `lastexecution_time < now - threshold`. Elapsed time MUST use the latest start stored in `lastexecution_time`, including for parallel tasks. Selection MUST NOT add enabled-state, deletion-state, task-group or detector exclusions.

#### Scenario: Apparently frozen task

- **GIVEN** a task is marked as running, has `freezedetected = 0` and last started 91 seconds ago
- **WHEN** the detector checks with `threshold = 90`
- **THEN** it includes that task

#### Scenario: Exact threshold boundary

- **GIVEN** a task's latest start is exactly `threshold` seconds old
- **WHEN** the detector runs
- **THEN** it omits that task until a later check exceeds the threshold

#### Scenario: Recent parallel start

- **GIVEN** an older execution exceeds the threshold but a newer parallel execution started within the threshold
- **WHEN** the detector evaluates the task
- **THEN** the newer `lastexecution_time` suppresses a freeze report for that task

#### Scenario: Task no longer running

- **GIVEN** a task's latest start is older than the threshold but its execution field is empty
- **WHEN** the detector runs
- **THEN** it omits that task

#### Scenario: Disabled task still marked as running

- **GIVEN** a disabled task meets all three selection conditions
- **WHEN** the detector runs
- **THEN** it includes that task

#### Scenario: Detector task meets the conditions

- **GIVEN** a detector task meets all three selection conditions
- **WHEN** the detector runs
- **THEN** it includes that task without excluding its UID, task type or command name

### Requirement: Table-mapped database connection

All freeze selection, marker resets and marker updates SHALL use the database connection configured by TYPO3 for `tx_scheduler_task`.

#### Scenario: Scheduler table on a named connection

- **GIVEN** TYPO3 maps `tx_scheduler_task` to connection `Archive`
- **WHEN** the detector runs
- **THEN** every database operation for that run uses `Archive`

### Requirement: Collective plain-text freeze notification

For a nonempty selection, the detector SHALL send one plain-text email listing every selected task's UID, identifier, latest start timestamp and elapsed seconds, plus the configured threshold. It SHALL use the installation's mail transport and sender settings without an additional notification lock.

#### Scenario: Several apparently frozen tasks

- **WHEN** the detector finds several eligible tasks
- **THEN** it sends one email containing each task and the configured threshold

#### Scenario: Missing identifier

- **GIVEN** an eligible task has no usable task identifier
- **WHEN** the report is composed
- **THEN** the entry uses `Unknown task` and retains its UID and timing information

#### Scenario: No eligible tasks

- **WHEN** selection returns no tasks
- **THEN** the detector sends no email

### Requirement: Freeze timestamp after mail delivery

Only after the mail transport accepts the report SHALL the detector set `freezedetected` to the current run's timestamp for exactly the selected UIDs. A mail error MUST propagate without marking those tasks as notified.

#### Scenario: Successful notification

- **WHEN** the transport accepts a report
- **THEN** the detector timestamps exactly the reported tasks with the run's current timestamp

#### Scenario: Failed notification

- **WHEN** the mail transport raises an error
- **THEN** the command fails and the selected tasks retain `freezedetected = 0` for a later attempt

### Requirement: Detection reporting and task-state preservation

Completed checks SHALL output `Detected frozen tasks: N` and exit with status `0`, including checks with findings. Input, database and mail errors MUST produce a nonzero exit. The detector MUST change no task state other than `freezedetected`.

#### Scenario: Successful check with findings

- **WHEN** a check reports two tasks and stores their notification markers
- **THEN** it outputs `Detected frozen tasks: 2` and exits with status `0`

#### Scenario: Successful check without findings

- **WHEN** no task is eligible for a report
- **THEN** it outputs `Detected frozen tasks: 0` and exits with status `0`

#### Scenario: Database error

- **WHEN** a database operation fails
- **THEN** the command reports the error and exits unsuccessfully

#### Scenario: Monitored task remains unchanged

- **WHEN** the detector reports a task
- **THEN** its running markers, latest start, enabled state, schedule, execution failure and `faildetected` remain unchanged
