# Tasks

## 1. Deployment-managed configuration

- [x] 1.1 Read delete sets by exact key and unit-test the table and SQL pair.
- [x] 1.2 Reject missing or malformed sets and cover failures with unit tests.
- [x] 1.3 Wire the read-only provider and verify its explicit service alias.
- [x] 1.4 Add a README configuration example matching the deployed tuple format.

## 2. CLI and Scheduler input

- [x] 2.1 Expose optional arguments and set option. Test defaults and CLI hints.
- [x] 2.2 Restrict raw input to direct CLI and test non-interactive CLI success.
- [x] 2.3 Reject legacy raw tasks and verify zero writes using Scheduler input.
- [x] 2.4 Reject mixed or incomplete input and verify zero writes on both paths.
- [x] 2.5 Resolve sets at execution and test changed and removed definitions.
- [x] 2.6 Apply mode and connection to sets and test parity across both paths.
- [x] 2.7 Document CLI usage and task migration. Check help against README.

## 3. Regression checks

- [x] 3.1 Run `composer test` and verify all configured checks pass.
