# Tasks

- Apply the contracts and test cases in `design.md` to each task below.
- Preserve the three capability specs unchanged.

## 1. Dependency prerequisites

- [x] 1.1 Get approval for the listed packages; record the user's decision.
- [x] 1.2 Declare approved packages; verify with `composer validate`.

## 2. Record deletion

- [x] 2.1 Add deletion ports, result and errors; verify typed PHP contracts.
- [x] 2.2 Extract the TCA adapter; unit-test fields and configuration errors.
- [x] 2.3 Extract the writer; unit-test queries, connections and error causes.
- [x] 2.4 Add the deletion service; fake-test modes, results and failures.
- [x] 2.5 Wire deletion and command errors; run input/output and logger tests.
- [x] 2.6 Remove the old deletion class; verify references and README API notes.

## 3. Shared detection contracts and adapters

- [x] 3.1 Add task/result DTOs and ports; verify types and result consistency.
- [x] 3.2 Add failure decoding; test malformed data and error-handler cleanup.
- [x] 3.3 Add row mapping; unit-test types, messages and identifier fallback.
- [x] 3.4 Use TYPO3 `RequestClock` for detectors; review the DI wiring.
- [x] 3.5 Add the text renderer; unit-test exact text and multiline messages.
- [x] 3.6 Add mail delivery and errors; test translation and review TYPO3 use.
- [x] 3.7 Wire shared adapters; review aliases and document results in README.

## 4. Failure detection

- [x] 4.1 Add the failure store; unit-test queries and exception translation.
- [x] 4.2 Add the failure service; test result reuse, ordering and failures.
- [x] 4.3 Wire its clock and command; test input, output, exits and logging.
- [x] 4.4 Remove the old failure service; check references and README API notes.

## 5. Freeze detection

- [x] 5.1 Add the freeze store; unit-test all queries and exception translation.
- [x] 5.2 Add the freeze service; fake-test timing, result reuse and failures.
- [x] 5.3 Wire its clock and command; test input, output, exits and logging.
- [x] 5.4 Remove replaced services/fixtures; check references and README notes.

## 6. Cross-cutting verification

- [x] 6.1 Verify private DI, all aliases and scoped clocks by config review.
- [x] 6.2 Check the final diff against all rules and the three capability specs.
- [x] 6.3 Run `composer lint` and `composer test`; resolve all new failures.
- [x] 6.4 Validate this change strictly with OpenSpec; verify a clean result.

## 7. Bundled command inputs

- [x] 7.1 Record input contracts in the design only; verify strict validation.
- [x] 7.2 Bundle deletion input in a DTO; verify service and command tests.
- [x] 7.3 Bundle detector inputs in DTOs; verify service and command tests.
- [x] 7.4 Document input DTO APIs; verify README and design consistency.
- [x] 7.5 Run lint, tests and strict OpenSpec validation; resolve failures.
- [x] 7.6 Keep main specs unchanged; verify `openspec validate --specs`.

## 8. Review follow-ups

- [x] 8.1 Move `DeleteMode` to `Database/Enum`; verify references and tests.
- [x] 8.2 Simplify the TCA field lookup; run its provider unit tests.
- [x] 8.3 Build requests in `create*Request()`; run the command tests.
- [x] 8.4 Justify the separate command error tests; verify PHPMD coupling.
- [x] 8.5 Drop the command delta specs; run strict validation.
- [x] 8.6 Move mail subjects and text to `Mail`; run renderer/sender tests.
- [x] 8.7 Split sender interfaces per workflow; verify aliases and services.
- [x] 8.8 Raise TYPO3 to `^14.3.6`; verify `composer validate` and emconf.
- [x] 8.9 Add the `extension-package` delta; verify strict validation.
- [x] 8.10 Run `composer lint`, `composer test` and strict validation.

## 9. Review corrections

- [x] 9.1 Translate TYPO3 mail failures; verify sender regression tests.
- [x] 9.2 Share request defaults with commands; verify CLI and service tests.
- [x] 9.3 Run lint, tests and strict OpenSpec validation; resolve failures.
- [x] 9.4 Render exception causes in command output and logs; run tests.
- [x] 9.5 Run lint, tests and strict OpenSpec validation; resolve failures.
- [x] 9.6 Rename stores and writer to `Database`/`Task` names; run all checks.

## Decisions during implementation

- Wrapper exception messages exclude vendor text; commands render the cause
  chain in console output and logs instead (user decision, 2026-12-01).
- The user approved raising TYPO3 core and scheduler to `^14.3.6` for
  `RequestClock` on 2026-12-01.
- The user approved adding `psr/clock ^1.0`, `psr/log ^3.0` and
  `doctrine/dbal ^4.0` as direct dependencies on 2026-11-17.
- Command arguments and options form one input DTO per application operation;
  its fields retain their scalar types or the existing `DeleteMode` enum.
