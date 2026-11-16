# database-record-deletion Specification

## Purpose

Disable, soft-delete or permanently delete SQL-selected records on the intended TYPO3 database connection.

## Requirements

### Requirement: Command arguments and defaults

`mklowlevel:deleteFromDatabase` SHALL require positional `table` and `where` arguments. `--connection` SHALL default to PHP `null`; `--mode` SHALL default to `soft`. Both options MUST require a value when supplied.

#### Scenario: Calling the command with defaults

- **WHEN** `mklowlevel:deleteFromDatabase tt_content "pid = 42"` runs
- **THEN** mode is `soft` and connection is PHP `null`, not the string `"null"`

#### Scenario: Missing required input

- **WHEN** `table` or `where` is missing or blank
- **THEN** the command fails without changing records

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
