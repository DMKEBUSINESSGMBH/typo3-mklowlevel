# Spec Delta

## MODIFIED Requirements

### Requirement: Command arguments and defaults

`mklowlevel:deleteFromDatabase` SHALL accept optional positional `table` and
`where` arguments and an optional `--delete-set=NAME`. A direct CLI invocation
MUST supply either both nonblank arguments or one named set. `--delete-set`
and `--connection` SHALL default to PHP `null`, and `--mode` to `soft`.
All three options MUST require a nonblank value when supplied.

#### Scenario: Calling the command with defaults

- **WHEN** `mklowlevel:deleteFromDatabase tt_content "pid = 42"` runs directly
- **THEN** it uses the supplied table and predicate in soft mode
- **AND** the connection option is PHP `null`

#### Scenario: Missing required input

- **WHEN** a direct CLI caller omits the set and either argument is blank or
  missing
- **THEN** the command fails before writing

#### Scenario: Combining a set with free input

- **WHEN** either entry point receives a set and a nonblank `table` or `where`
- **THEN** the command fails before writing

#### Scenario: Empty set name

- **WHEN** either entry point explicitly supplies `--delete-set` without a
  nonblank name
- **THEN** the command fails before writing

## ADDED Requirements

### Requirement: Deployment-managed delete sets

The command SHALL resolve the selected name as a literal key in
`$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets']` on each
run. Each entry MUST be an ordered pair of nonblank strings, table then SQL
predicate. Only the deployment SHALL define, change or remove sets.

#### Scenario: Using the same set from CLI and Scheduler

- **GIVEN** a set defines a table and a predicate involving multiple columns
- **WHEN** the CLI or Scheduler selects that set
- **THEN** it uses the configured table and the verbatim predicate
- **AND** it applies the same mode, connection and affected-row semantics

#### Scenario: Missing or malformed set

- **WHEN** the selected name is unknown or its entry is incomplete, has the
  wrong shape, or contains a blank or non-string value
- **THEN** the command fails before writing

#### Scenario: Updating or removing a scheduled set

- **GIVEN** a saved task references a set by name
- **WHEN** the deployment changes its definition or removes the set
- **THEN** the next run uses the new definition or fails before writing if
  the set was removed

#### Scenario: Backend administration

- **WHEN** a backend administrator configures a cleanup or extension settings
- **THEN** they cannot create, change, override or delete a set definition

### Requirement: Scheduler execution requires a delete set

The command SHALL remain schedulable. Every Scheduler run MUST select a set
and leave both positional fields blank. The command MUST enforce this at
execution for manual and cron-triggered tasks, including tasks saved before
the upgrade. The Scheduler SHALL offer both `--mode` and `--connection`.

#### Scenario: Configuring the task

- **WHEN** an administrator opens the Scheduler command form
- **THEN** both positional fields are visible and marked "CLI only"
- **AND** the form offers `--delete-set`, `--mode` and `--connection`

#### Scenario: Explicit mode and connection

- **WHEN** a task supplies a valid set, blank positional fields,
  `--mode=hard` and `--connection=Archive`
- **THEN** it hard-deletes the matching rows on the Archive connection

#### Scenario: Existing task with raw arguments

- **GIVEN** a saved task supplies a table and predicate without a set
- **WHEN** it runs from the backend or through `scheduler:run` on the CLI
- **THEN** the task fails before writing

#### Scenario: Missing set with empty Scheduler fields

- **WHEN** a scheduled run receives neither a set nor a positional value
- **THEN** the task fails before writing
