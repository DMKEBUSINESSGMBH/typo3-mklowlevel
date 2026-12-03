# Spec Delta

## ADDED Requirements

### Requirement: PHP compatibility reporting

`composer test:phpcompatibility` SHALL check first-party PHP files for
compatibility with PHP 8.2 through 8.5 as part of `composer test`.

#### Scenario: Incompatible PHP syntax

- **WHEN** a checked file uses syntax that requires PHP 8.3
- **THEN** the compatibility check reports the finding and exits nonzero

#### Scenario: Compatible code

- **WHEN** all checked files pass the compatibility rules
- **THEN** the command succeeds without modifying source files
