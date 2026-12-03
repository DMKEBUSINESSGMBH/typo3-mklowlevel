# development-quality-checks Specification

## Purpose

Provide repeatable package-local quality checks and focused unit-test infrastructure on PHP 8.2.

## Requirements

### Requirement: Package-local development dependencies

Development dependencies SHALL support PHP 8.2 and install into `.Build/vendor`, with binaries in `.Build/bin`.

#### Scenario: Installing development tools

- **WHEN** Composer installs development dependencies on PHP 8.2
- **THEN** dependencies and tool binaries use the configured `.Build` paths

### Requirement: Available quality tools

PHP CS Fixer normal/risky, PHPCS, PHPMD, PHPStan, PHPUnit, Rector, TYPO3 Rector and Parallel Lint MUST be development dependencies with documented Composer commands.

#### Scenario: Listing available checks

- **WHEN** a developer lists Composer scripts
- **THEN** every requested check has a documented package-local command
- **AND** no check requires external `yamllint`

### Requirement: PHP syntax linting

`lint:php` SHALL use `php-parallel-lint/php-parallel-lint` to check first-party PHP source, tests and applicable root configuration files.

#### Scenario: Valid PHP syntax

- **WHEN** `composer lint:php` checks valid PHP files
- **THEN** it exits successfully

#### Scenario: Invalid PHP syntax

- **WHEN** `composer lint:php` checks a file containing a syntax error
- **THEN** `composer lint:php` reports the file and exits unsuccessfully without rewriting it

### Requirement: YAML syntax linting

`lint:yaml` SHALL run the package-local TYPO3 `lint:yaml` command on `Configuration/` without a running website or database.

#### Scenario: Valid YAML syntax

- **WHEN** `composer lint:yaml` checks valid configuration files
- **THEN** it exits successfully without website or database access

#### Scenario: Invalid YAML syntax

- **WHEN** `composer lint:yaml` checks a file containing a syntax error
- **THEN** `composer lint:yaml` reports the file and exits unsuccessfully without rewriting it

### Requirement: Quality command groups

`lint` SHALL run both syntax checks. `test` SHALL run non-coverage test checks. `runqa` SHALL execute `fix`, `lint` and `test` in that order.

#### Scenario: Running the quality workflow

- **WHEN** `composer runqa` completes successfully
- **THEN** fixing, syntax checks and test checks have run in that order

### Requirement: Reporting commands preserve source files

Reporting commands SHALL preserve source files and MUST NOT install dependencies. Clean nonempty checks SHALL succeed; findings SHALL cause a nonzero exit. Automatic fixes MUST use separate fixing commands.

#### Scenario: Reporting a coding-standard violation

- **WHEN** a reporting command finds a coding-standard violation
- **THEN** it reports the finding and exits unsuccessfully without rewriting the file

#### Scenario: Applying an explicit fix

- **WHEN** a developer runs a fixing command
- **THEN** it applies configured fixes to first-party files
- **AND** the corresponding reporting command can verify the result

### Requirement: Checks remain scoped to this extension

Checks SHALL use extension-relative first-party paths, excluding dependencies, generated files, caches and parent-project files. PHPCS SHALL enforce 120 characters per PHP line; PHPStan SHALL use level 8.

#### Scenario: Running checks from the package root

- **WHEN** a developer runs the package's checks
- **THEN** checked paths remain inside the extension's first-party scope

#### Scenario: Reporting an overlong PHP line

- **WHEN** a checked PHP file contains a line longer than 120 characters
- **THEN** the line-length check reports the violation

### Requirement: Isolated unit-test discovery

Unit tests SHALL load the package-local autoloader and discover `Tests/Unit/` without a site or database. An initially empty suite MUST be reported without artificial passing tests.

#### Scenario: Discovering a critical-logic unit test

- **GIVEN** a valid unit test under `Tests/Unit/`
- **WHEN** the unit command runs
- **THEN** the unit command discovers and executes it without live database access

#### Scenario: Verifying the initial empty suite

- **WHEN** the unit command runs before testable business logic exists
- **THEN** it reports zero tests without placeholder assertions

### Requirement: Focused coverage reporting

An optional coverage command SHALL measure only production classes when a driver is available. Tests MUST prioritize critical behavior; 80% coverage SHALL be an indicative target without a minimum gate or cap.

#### Scenario: Reporting production-code coverage

- **GIVEN** production code, unit tests and a coverage driver
- **WHEN** the coverage command runs
- **THEN** it reports production-class coverage excluding framework, generated and test code

### Requirement: PHP compatibility reporting

`composer test:phpcompatibility` SHALL check first-party PHP files for
compatibility with PHP 8.2 through 8.5 as part of `composer test`.

#### Scenario: Incompatible PHP syntax

- **WHEN** a checked file uses syntax that requires PHP 8.3
- **THEN** the compatibility check reports the finding and exits nonzero

#### Scenario: Compatible code

- **WHEN** all checked files pass the compatibility rules
- **THEN** the command succeeds without modifying source files

### Requirement: GitHub PHP check triggers

The PHP workflow SHALL run on push, pull request, manual dispatch and
each Monday at 06:30 UTC.

#### Scenario: Contributor requests checks

- **WHEN** GitHub receives a push, pull request or manual workflow dispatch
- **THEN** it starts the PHP checks for that event

#### Scenario: Scheduled check

- **WHEN** the Monday 06:30 UTC schedule fires
- **THEN** GitHub runs the PHP checks on the default branch

### Requirement: PHP check matrix

The workflow SHALL run lint, static checks and PHPUnit on each of PHP 8.2,
8.3, 8.4 and 8.5 with the declared TYPO3 core and Scheduler constraints.

#### Scenario: Checks run in a fresh checkout

- **WHEN** a PHP run starts from a clean checkout without a lockfile
- **THEN** each job validates the Composer manifest and installs dev tools
- **AND** lint checks PHP and YAML on all four interpreters

#### Scenario: Lint passes

- **WHEN** all lint jobs pass
- **THEN** each PHP version runs PHP CS Fixer, line length, Rector,
  the package-local `composer test:phpcompatibility`, PHPMD and PHPStan
  as individually reported checks

#### Scenario: Quality checks pass

- **WHEN** lint and all static checks pass
- **THEN** PHPUnit runs the unit suite for TYPO3 `^14.3.6` on each PHP
  version without a site or database

#### Scenario: A stage fails

- **WHEN** a lint or static check fails
- **THEN** the PHP workflow fails and dependent stages are skipped

#### Scenario: A unit matrix entry fails

- **WHEN** PHPUnit fails on one PHP version
- **THEN** the PHP workflow reports failure and other unit jobs can finish
