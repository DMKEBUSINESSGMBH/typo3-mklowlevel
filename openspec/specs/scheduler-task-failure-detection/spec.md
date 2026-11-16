# scheduler-task-failure-detection Specification

## Purpose

Notify developers about failed TYPO3 Scheduler tasks while retaining existing notification timestamps and reminder behavior.

## Requirements

### Requirement: Failure-detection command inputs

`mklowlevel:taskFailDetection` SHALL require a valid single email address as `receiver`. `--remember-after` SHALL accept a nonnegative integer interval in seconds, defaulting to `3600`, and require a value when supplied.

#### Scenario: Default reminder interval

- **WHEN** `mklowlevel:taskFailDetection developer@example.org` runs
- **THEN** it uses that recipient and a reminder interval of 3600 seconds

#### Scenario: Invalid command input

- **WHEN** the recipient is missing or invalid, or the interval is negative, fractional or nonnumeric
- **THEN** the command fails before database writes or mail delivery

#### Scenario: Zero reminder interval

- **WHEN** the command receives `--remember-after=0`
- **THEN** it uses a zero-second interval with the same strict timestamp comparison

### Requirement: Native Scheduler availability

The command SHALL remain available as a native TYPO3 Scheduler command task with its recipient and reminder interval configurable through the standard command parameters.

#### Scenario: Scheduling the detector

- **WHEN** an administrator configures the command as a Scheduler task
- **THEN** the standard form accepts the recipient and reminder interval without an extension-specific form

### Requirement: Existing notification-state compatibility

The extension SHALL retain `tx_scheduler_task.faildetected` as a nonnullable unsigned integer Unix timestamp with default `0`. Existing values MUST remain usable without a data migration; a fresh installation SHALL receive the same column definition.

#### Scenario: Replacing the legacy detector

- **GIVEN** a task has a recent nonzero `faildetected` value written by `mklib`
- **WHEN** the new detector runs before that marker expires
- **THEN** it retains the value and suppresses notification for that task

#### Scenario: Fresh installation

- **WHEN** the extension's schema is applied without an existing legacy column
- **THEN** `tx_scheduler_task.faildetected` is created with the compatible type and default

### Requirement: Reminder timestamp reset

Before selecting failures, the detector SHALL set `faildetected` to `0` for every row whose marker is strictly less than the current timestamp minus the reminder interval. Equality MUST retain the marker; the reset MUST NOT depend on the task's current failure or enabled state.

#### Scenario: Expired reminder

- **GIVEN** the interval is 3600 and a marker is 3601 seconds old
- **WHEN** the detector runs
- **THEN** it resets the marker to `0` before failure selection

#### Scenario: Exact reminder boundary

- **GIVEN** the interval is 3600 and a marker is exactly 3600 seconds old
- **WHEN** the detector runs
- **THEN** it retains that marker and does not send a reminder for that task

#### Scenario: Expired marker on a healthy or disabled task

- **GIVEN** a healthy or disabled task has an expired marker
- **WHEN** the detector runs
- **THEN** it resets that marker without selecting the task for notification

### Requirement: Legacy failure selection without self-exclusion

The detector SHALL select rows satisfying `faildetected = 0`, `lastexecution_failure != ''` and `disable = 0`. It MUST NOT exclude rows by detector UID, task type or command name, or add task-group or deletion-state filters.

#### Scenario: Eligible failed task

- **GIVEN** a task is enabled, has a stored execution failure and has `faildetected = 0`
- **WHEN** the detector selects failures
- **THEN** it includes that task

#### Scenario: Ineligible task

- **GIVEN** a task is disabled, has no stored execution failure or retains a nonzero marker
- **WHEN** the detector selects failures
- **THEN** it omits that task

#### Scenario: Detector task with a previous failure

- **GIVEN** a detector task meets all failure-selection conditions
- **WHEN** the detector selects failures
- **THEN** it includes that detector task

#### Scenario: New failure during the reminder interval

- **GIVEN** a notified task succeeds and later fails again before its marker expires
- **WHEN** the detector runs
- **THEN** the retained marker still suppresses notification

### Requirement: Table-mapped database connection

All failure selection and notification-marker updates SHALL use the database connection configured by TYPO3 for `tx_scheduler_task`.

#### Scenario: Scheduler table on a named connection

- **GIVEN** TYPO3 maps `tx_scheduler_task` to connection `Archive`
- **WHEN** the detector runs
- **THEN** selection, reminder resets and marker updates all execute on `Archive`

### Requirement: Collective plain-text notification

For a nonempty selection, the detector SHALL send one plain-text email containing every selected task's UID, task identifier and stored execution error. It SHALL use the installation's mail transport and sender settings without an additional notification lock.

#### Scenario: Several failed tasks

- **WHEN** the detector finds several eligible tasks
- **THEN** it sends one email listing each UID, task identifier and error

#### Scenario: No eligible tasks

- **WHEN** failure selection returns no tasks
- **THEN** the detector sends no email

#### Scenario: Missing task identifier

- **GIVEN** an eligible failed task has no usable task identifier
- **WHEN** its notification is composed
- **THEN** its UID and error remain included with an explicit unknown-identifier label

### Requirement: Readable stored failure details

Notifications SHALL include the readable `message` from structured `lastexecution_failure` data when available, preserving multiline text. If decoding fails or yields no usable message, they MUST include the stored value rather than omit the task or abort the notification.

#### Scenario: Structured execution failure

- **GIVEN** `lastexecution_failure` contains a serialized or JSON error structure with a message
- **WHEN** its notification is composed
- **THEN** the text includes that message

#### Scenario: Unstructured execution failure

- **GIVEN** the stored failure is plain text, malformed or lacks a usable structured message
- **WHEN** its notification is composed
- **THEN** the text includes the original stored value

### Requirement: Notification timestamp after mail delivery

Only after the mail transport accepts the notification SHALL the detector set `faildetected` to the current run's timestamp for the selected UIDs. Mail failures MUST propagate without marking those tasks as notified.

#### Scenario: Successful notification

- **WHEN** the transport accepts a notification
- **THEN** the detector timestamps exactly the tasks included in that notification

#### Scenario: Failed notification

- **WHEN** mail delivery raises an error
- **THEN** the command fails and the selected tasks retain `faildetected = 0` for a later attempt

### Requirement: Detection reporting and task-state preservation

Completed checks SHALL report the selected task count and exit successfully, including checks that find failures. Input, database and mail errors MUST produce a nonzero exit. The detector MUST NOT change task state other than `faildetected`.

#### Scenario: Successful check with failures

- **WHEN** a check finds two failures, sends the mail and stores their markers
- **THEN** it reports two detected failures and exits with status `0`

#### Scenario: Successful check without failures

- **WHEN** a check finds no eligible failures
- **THEN** it reports zero detected failures and exits with status `0`

#### Scenario: Database failure

- **WHEN** a database operation fails
- **THEN** the command reports the error and exits unsuccessfully

#### Scenario: Monitored task remains unchanged

- **WHEN** a task is detected and reported
- **THEN** its execution failure, enabled state, schedule and execution state remain unchanged
