# Proposal

## Why

- The command services combine application workflows with database queries,
  TYPO3 configuration, time access and notification formatting. These boundaries
  conflict with the development rules and make isolated contract tests harder.
- Refactor the existing capabilities to the agreed component structure, with
  immutable service results shared by notification delivery and command output.

## What Changes

- Move the three application operations into `Database/Service` and
  `Scheduler/Service`; inject narrow interfaces for their infrastructure needs.
- Extract persistence, row mapping, failure decoding, TCA configuration and
  mail delivery into dedicated adapters; read time through TYPO3's PSR-20
  `RequestClock`.
- Return a deletion result and a shared detection result. For each detection
  run, pass the same result object to the mail adapter and return it to the
  command after successful marker updates.
- Move `DeleteMode` from the top-level `Enum` namespace into the `Database`
  component.
- Bundle each command's arguments and options in one immutable input DTO for
  its application service. Keep the DTO fields scalar or the existing
  `DeleteMode` enum; retain grouped task data and service result DTOs.
- Introduce typed boundary exceptions, explicit dependency injection aliases
  and focused unit tests that exercise real services with interface fakes.
- Preserve command names, arguments, options, defaults, output, exit semantics,
  SQL selection rules, notifications and existing Scheduler marker columns.
- Exclude entity models, generic repositories, strategy frameworks, new command
  features, database migrations, notification locks and unrelated cleanup.

## Capabilities

### New Capabilities

- None; this change adds no externally observable capability.

### Modified Capabilities

- `extension-package`: raise the supported TYPO3 version to `^14.3.6`, the
  first release providing `RequestClock`.
- Existing CLI, query and notification behavior remains authoritative.
  Input DTOs are internal design decisions, recorded in `design.md` only.

## Impact

- Replace the current four `Classes/Service` implementations and update the
  three command constructors, result handling and expected error handling.
- Add component DTOs, interfaces, exceptions and infrastructure adapters; wire
  them in `Configuration/Services.yaml` and reorganize `Tests/Unit` accordingly.
- **BREAKING (PHP services only):** namespaces, constructors, input signatures
  and return types change. CLI and Scheduler integrations remain compatible;
  downstream PHP consumers of the old service classes must migrate.
- Declare the already installed `psr/clock`, `psr/log` and `doctrine/dbal`
  packages used by the new boundaries as direct requirements. The user
  approved them as `change-scope.md` requires; no package is installed.
- **BREAKING (installation):** TYPO3 14.0 to 14.3.5 is no longer supported;
  `composer.json` and `ext_emconf.php` require 14.3.6 for core and scheduler.
- Keep developer architecture notes in `README.md`; preserve its command
  sections and their argument/option tables.
