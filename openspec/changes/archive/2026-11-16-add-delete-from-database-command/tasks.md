# Tasks

- Prerequisite: complete `setup-extension-and-qa`.

## 1. Command input and service boundary

- [x] 1.1 Define the command, mode enum and injected service boundary with a direct Symfony Console dependency (Composer, autoload and command-definition checks).
- [x] 1.2 Implement arguments, value-required options, defaults and validation (isolated tests reject invalid input before writing).
- [x] 1.3 Document command syntax and defaults in help and `README.md` (rendered help matches the command definition).

## 2. Connection selection

- [x] 2.1 Implement mapped/named connection selection and query creation from the selected connection (critical override tests).
- [x] 2.2 Preserve literal connection names and reject unknown/empty names without fallback (isolated error tests).
- [x] 2.3 Document mapped and explicit connections with README examples (examples match the option contract).

## 3. TCA-driven updates and direct deletion

- [x] 3.1 Resolve disabled/deletion fields through the TCA schema API (custom-field and missing/empty-configuration tests).
- [x] 3.2 Implement disable/soft UPDATE operations with integer flag `1` (tests preserve the selected connection and exact predicate).
- [x] 3.3 Implement hard DELETE without TCA access (a unit test covers a table without TCA).
- [x] 3.4 Report affected rows and operation failures (isolated tests cover zero matches and SQL exceptions).
- [x] 3.5 Document all modes, custom flags and direct SQL semantics (examples state the selected connection's SQL dialect).

## 4. Integrated verification

- [x] 4.1 Verify unit tests, lint and quality checks on the supported PHP target (critical behavior and optional coverage reviewed against the indicative 18% goal).
- [x] 4.2 Verify command discovery/help in an isolated installation or bootstrap (registration evidence or environment limits recorded without live-site changes).
- [x] 4.3 Rename the command to `mklowlevel:deleteFromDatabase`, document the extension-prefix rule and verify tests, help and discovery.
