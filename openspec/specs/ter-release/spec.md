# ter-release Specification

## Purpose

Let maintainers publish the tagged source of `mklowlevel` to the TYPO3
Extension Repository from GitHub.

## Requirements

### Requirement: Release tag selection

The TER workflow SHALL run only on a pushed tag of the form
`v<major>.<minor>.<patch>`, with one or more decimal digits per component.

#### Scenario: Maintainer pushes a version tag

- **WHEN** a maintainer pushes the tag `v1.12.3`
- **THEN** GitHub starts the TER job for the tagged commit

#### Scenario: Other refs and events

- **WHEN** a branch is pushed, a pull request runs, or a tag such as
  `1.12.3` or `v1.12.3-rc1` is pushed
- **THEN** the TER workflow does not publish a version

### Requirement: Publish the tagged extension

The release job SHALL publish the tagged checkout under the TER key
`mklowlevel`, using the tag without its leading `v` as the version.
The upload comment SHALL identify the released version.

#### Scenario: TER accepts a release

- **GIVEN** the tagged metadata declares version `1.12.3` and the Actions
  secret `TYPO3_API_TOKEN` permits uploads for `mklowlevel`
- **WHEN** the job processes `v1.12.3`
- **THEN** TER receives the tagged extension as version `1.12.3`
- **AND** the job reports success after TER accepts the upload

#### Scenario: Publication fails

- **WHEN** the token is missing or TER rejects the upload
- **THEN** the release job fails without exposing the token
