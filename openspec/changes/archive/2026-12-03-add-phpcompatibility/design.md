# Design

## Context

- The package resolves dependencies for PHP 8.2.0 and uses PHPCS 4.

## Goals / Non-Goals

- Provide one reporting command for developers and CI.

## Decisions

- Require `phpcompatibility/php-compatibility` at `^10.0@alpha` in
  `require-dev`. Limit the stability allowance to this package.
- Allow the PHPCS standards installer and run the package-local PHPCS
  with the PHPCompatibility standard and `testVersion` set to `8.2-8.5`.
  Use the first-party PHP paths covered by syntax linting.

## Risks / Trade-offs

- Fresh installs can resolve newer 10.x releases. Verify standard
  discovery and an incompatible syntax example after installation.
