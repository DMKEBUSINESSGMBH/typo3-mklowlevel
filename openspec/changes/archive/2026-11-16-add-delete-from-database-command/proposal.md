# Proposal

## Problem/Goal

- Provide the first maintenance command after `setup-extension-and-qa`.
- Disable or delete SQL-selected records on the intended TYPO3 database connection.

## Planned Scope

- New capability `database-record-deletion`: the `mklowlevel:deleteFromDatabase` command with required `table` and `where` arguments.
- Optional `--connection` with native PHP `null` as default; omission uses the table mapping, an explicit name overrides it.
- Optional `--mode` with `disable`, `soft` and `hard`; default `soft`.
- TCA-defined disabled/deletion flags set to integer `1`; missing required configuration raises an exception before writing.
- Direct DELETE for hard deletion, including tables without TCA.
- Exact SQL selection, input validation, affected-row reporting and nonzero error exits.
- Constructor-injected command/service separation under `Classes/` and focused unit tests under `Tests/Unit/`.
- Command help, README examples and package-local quality verification.

## Out-of-Scope

- Extension/toolchain setup, covered by the prerequisite change.
- DataHandler processing, relation cleanup and cache management.
- Previews, confirmation prompts and additional command options.
- Functional-test infrastructure, live-site dependency changes and live database operations during development.
