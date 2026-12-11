# Proposal

## Why

- Backend administrators can schedule database writes against a table and SQL
  predicate of their choice. Customer administrators need to schedule approved
  cleanups while integrators retain control of which records they can target.

## What Changes

- Introduce named delete sets. Each set supplies one table and one SQL
  predicate from deployment-managed TYPO3 configuration.
- Add `--delete-set=NAME` to `mklowlevel:deleteFromDatabase`. Direct CLI
  callers can select a set or supply the existing positional pair.
- **BREAKING** Require a delete set for every Scheduler execution, including
  saved tasks. Keep both positional fields visible and mark them “CLI only”.
- Allow `--mode` and `--connection` with either input form. Complex SQL
  predicates continue to use the selected connection's dialect.

## Capabilities

### New Capabilities

- None.

### Modified Capabilities

- `database-record-deletion` gains delete-set selection and restricts direct
  table and predicate input to CLI callers.

## Impact

- Affects the deletion command, its configuration lookup, unit tests and README.
  The existing record deletion service and database writer handle resolved sets.
- Integrators migrate scheduled cleanups by deploying a set, clearing both
  positional fields and entering its name in the existing task. The backend
  provides no editor for set definitions.
