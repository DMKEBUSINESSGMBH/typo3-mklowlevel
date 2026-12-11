# database-record-deletion Specification

## Purpose

Disable, soft-delete or permanently delete SQL-selected records on the intended TYPO3 database connection.

## Requirements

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

### Requirement: Table-based connection selection

Omitted `--connection` SHALL select the table's mapped connection, or TYPO3's default connection when no mapping exists.

#### Scenario: Using a mapped connection

- **GIVEN** `tx_example_record` maps to `Archive`
- **WHEN** the command targets that table without `--connection`
- **THEN** the operation executes on `Archive`

#### Scenario: Using the default connection

- **GIVEN** the table has no connection mapping
- **WHEN** the command runs without `--connection`
- **THEN** the operation executes on TYPO3's default connection

### Requirement: Explicit connection override

Explicit `--connection` SHALL override the table mapping. Unknown or empty names MUST fail without fallback. The literal `null` MUST remain a connection name.

#### Scenario: Overriding a table mapping

- **GIVEN** the table maps to `Archive`
- **WHEN** the command receives `--connection=Reporting`
- **THEN** the operation executes only on `Reporting`

#### Scenario: An unknown connection name

- **WHEN** the command receives an unknown connection name
- **THEN** it fails without executing on the mapped or default connection

#### Scenario: An empty connection name

- **WHEN** the command receives `--connection=""`
- **THEN** it fails before writing without falling back

#### Scenario: A literal null connection name

- **WHEN** the command receives `--connection=null`
- **THEN** it resolves the connection named `null`

### Requirement: Disable records using the TCA field

`disable` mode SHALL set the field named by TCA `ctrl.enablecolumns.disabled` to integer `1` for every matching record. Missing or empty configuration MUST raise an exception before writing.

#### Scenario: Using a custom disabled field

- **GIVEN** the configured disabled field is `is_inactive`
- **WHEN** disable mode runs with `where` set to `pid = 42`
- **THEN** matching records receive `is_inactive = 1`; other records remain unchanged

#### Scenario: No disabled field is configured

- **GIVEN** usable disabled-field configuration is absent
- **WHEN** disable mode runs
- **THEN** an exception identifies the missing configuration and no records change

### Requirement: Soft-delete records using the TCA field

`soft` mode SHALL set the field named by TCA `ctrl.delete` to integer `1` for every matching record. Missing or empty configuration MUST raise an exception before writing.

#### Scenario: Using a custom deletion field

- **GIVEN** the configured deletion field is `is_deleted`
- **WHEN** soft mode runs with `where` set to `pid = 42`
- **THEN** matching records remain present with `is_deleted = 1`; other records remain unchanged

#### Scenario: No deletion field is configured

- **GIVEN** usable deletion-field configuration is absent
- **WHEN** the command runs in its default mode
- **THEN** an exception identifies the missing configuration and no records change

### Requirement: Hard-delete matching records

`hard` mode SHALL directly DELETE matching records, including tables without TCA. It MUST NOT require disabled-field or deletion-field configuration.

#### Scenario: Deleting from a table without TCA

- **GIVEN** an existing table has no TCA definition
- **WHEN** hard mode runs with a matching predicate
- **THEN** matching records are physically removed; other records remain present

### Requirement: SQL predicate determines the affected records

All modes SHALL apply `where` directly in the selected database's SQL dialect without added visibility, deletion, language, workspace or page filters. SQL errors MUST fail the command.

#### Scenario: Matching hidden or already deleted records

- **GIVEN** hidden or deleted records satisfy `where`
- **WHEN** the operation executes
- **THEN** those records are included

#### Scenario: Explicitly matching every record

- **WHEN** the command runs with `where` set to `1 = 1`
- **THEN** the operation applies to every record in the selected table

#### Scenario: Invalid SQL condition

- **WHEN** the database rejects `where`
- **THEN** the command reports the database error and exits unsuccessfully

### Requirement: Mode validation and exit status

Only `disable`, `soft` and `hard` SHALL be valid modes. Invalid modes MUST fail before writing. Completed operations SHALL report affected rows and exit successfully, including zero matches; exceptions SHALL produce a nonzero exit.

#### Scenario: Invalid mode

- **WHEN** the command receives `--mode=remove`
- **THEN** it rejects the value without changing records

#### Scenario: No matching records

- **WHEN** a valid command matches no records
- **THEN** it reports zero affected rows and exits successfully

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
