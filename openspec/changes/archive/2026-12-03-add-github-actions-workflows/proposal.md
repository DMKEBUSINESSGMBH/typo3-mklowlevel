# Proposal

## Why

- Contributors need the same PHP checks on GitHub that DMK runs for
  `mklog` and `mksanitizedparameters`. Maintainers need to publish a tagged
  version of `mklowlevel` to the TYPO3 Extension Repository (TER).

## What Changes

- Add PHP checks for pushes, pull requests, manual runs and the Monday
  schedule. Run lint, quality checks and PHPUnit on PHP 8.2 through 8.5
  against the extension's supported TYPO3 constraint, `^14.3.6`.
- Run the PHPCompatibility command from `add-phpcompatibility` alongside the
  Composer checks, including the project's line-length check.
- Publish the tagged checkout to TER when a maintainer pushes a release tag
  such as `v0.1.0`. Document the GitHub and TER setup in `README.md`.

## Capabilities

### New Capabilities

- `ter-release` covers the tag trigger, version, credentials and TER upload.

### Modified Capabilities

- `development-quality-checks` gains a GitHub Actions workflow for the package's reporting commands.

## Impact

- Two files under `.github/workflows/`, and the developer README.
  Tailor runs in the release job.
- Repository provisioning, transferring Git history and choosing visibility
  are hosting operations outside this repository change.
