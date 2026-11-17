# Change Scope — Focused Changes, Legacy Code, Dependencies

A change does what was requested, follows these rules in everything it adds or
modifies, and leaves unrelated code alone.

## Scope

- The scope is the user's request or the active OpenSpec change.
- Leave code you touch better than you found it, limited to the methods you
  modify: clarify names, add missing types, extract a small private method,
  remove dead code.
- Without an explicit request, do not restructure classes or namespaces outside
  the scope, introduce new patterns, or edit files the change does not otherwise
  need.
- An explicitly requested refactoring is a task of its own. Its agreed scope may
  move classes, change namespaces, and introduce layer boundaries.

## Legacy Code

- Code that violates these rules is never a template (see `overview.md`).
- New and modified code follows these rules even when the surrounding code does
  not.
- When new code needs legacy behavior, put the legacy code behind an interface
  of the new code instead of extending it. Do not add new responsibilities to a
  class that already violates Single Responsibility.
- Moving legacy code into the architecture is an explicit refactoring change,
  planned per capability. Preserve documented CLI and scheduler contracts unless
  the change explicitly modifies them.

## YAGNI

- Build what the specs require. No options, configuration, extension points, or
  abstractions for hypothetical needs.

## Libraries and Dependencies

- Before writing infrastructure or generic code, check in this order: PHP
  built-ins, TYPO3 core APIs, installed Symfony components, other installed
  packages.
- Do not reimplement functionality those already provide (mail, HTTP, retry,
  validation, caching, logging, clock, serialization).
- Adding a Composer dependency or using an external service requires the user's
  explicit approval and is recorded in the proposal or design.
- Business logic specific to the domain is always our own code.
