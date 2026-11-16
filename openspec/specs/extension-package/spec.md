# extension-package Specification

## Purpose

Make mklowlevel installable with consistent metadata, runtime constraints and injectable services.

## Requirements

### Requirement: Supported runtime versions

The extension SHALL support TYPO3 `^14.0` and PHP `^8.2`, including runtime compatibility with PHP 8.2.

#### Scenario: Installation on the minimum supported PHP version

- **WHEN** Composer resolves the extension on PHP 8.2 with TYPO3 14
- **THEN** its runtime constraints permit installation

#### Scenario: Unsupported TYPO3 major

- **WHEN** Composer resolves the extension alongside TYPO3 13 or 15
- **THEN** its TYPO3 constraint rejects the combination

### Requirement: Consistent extension identity

The package SHALL identify the extension as `mklowlevel`. Composer metadata and `ext_emconf.php` MUST agree on identity, version and runtime constraints.

#### Scenario: Discovering the installed extension

- **WHEN** TYPO3 reads the package metadata
- **THEN** it recognizes `mklowlevel` without the deprecated `ext_emconf.php` metadata fallback

#### Scenario: Reading legacy distribution metadata

- **WHEN** tooling reads `ext_emconf.php`
- **THEN** identity, version and constraints match Composer metadata

### Requirement: Autoloadable extension services

The extension SHALL autoload production classes from `Classes/` and support constructor injection and autoconfiguration.

#### Scenario: Adding an injectable service

- **GIVEN** an eligible class in the production namespace under `Classes/`
- **WHEN** TYPO3 builds the service container
- **THEN** the class supports constructor injection and its autoconfiguration attributes are recognized
