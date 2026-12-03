# Proposal

## Why

- Developers need to detect PHP compatibility issues across PHP 8.2–8.5
  before the hosted workflow is introduced.

## What Changes

- Add PHPCompatibility to the development tools and expose a package-local
  reporting command, both standalone and as part of `composer test`.

## Capabilities

### New Capabilities

### Modified Capabilities

- `development-quality-checks` gains PHP compatibility reporting.

## Impact

- Update the Composer development configuration and the developer README.
  The subsequent workflow change consumes the command.
