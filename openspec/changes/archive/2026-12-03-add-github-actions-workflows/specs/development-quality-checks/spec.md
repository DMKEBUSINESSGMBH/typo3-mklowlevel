# Spec Delta

## ADDED Requirements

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
  the package-local `composer test:phpcompatibility`, PHPMD and PHPStan as individually reported checks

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
