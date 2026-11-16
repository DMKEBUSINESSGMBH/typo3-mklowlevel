# Proposal

## Problem/Goal

- Establish an installable `mklowlevel` extension before adding database maintenance commands.
- Provide reproducible quality checks and unit-test infrastructure at the supported PHP floor.

## Planned Scope

- New capability `extension-package`: TYPO3 `^14.0`, PHP `^8.2`, package `dmk/mklowlevel` and consistent extension metadata.
- Production classes under `Classes/`, private autowired services and development autoloading for `Tests/`.
- Package-local dependencies in `.Build/vendor`, binaries in `.Build/bin` and ignored generated files.
- New capability `development-quality-checks`: PHP CS Fixer normal/risky, PHPCS line length, PHPMD, PHPStan, PHPUnit, Rector and TYPO3 Rector.
- PHP syntax checks with Parallel Lint and YAML syntax checks with TYPO3 `lint:yaml`.
- Separate reporting and fixing scripts, grouped as `lint`, `test` and `fix`; `runqa` executes `fix → lint → test`.
- Empty initial unit suite, optional coverage and critical-logic testing with an indicative 80% target.
- Installation, command and verification documentation in `README.md`.

## Out-of-Scope

- Maintenance command implementation.
- Changes to the parent project, its dependencies or database.
- Website setup, CI, browser or functional-test infrastructure.
- External `yamllint` tooling.
