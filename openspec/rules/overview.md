# Development Rules — Overview

These rules describe how PHP code in this extension is designed and written:
clean code, SOLID, and a layered architecture aligned with TYPO3 and Symfony.
They apply to production code (`Classes/`), service configuration
(`Configuration/`), and unit tests (`Tests/Unit/`).

The rules govern only the code of this extension. TYPO3 core and other
packages deviate from them in places; such deviations are known and neither
relax these rules nor serve as a template.

## How to Read the Rules

- Read every file in `openspec/rules/` before planning, implementing, or
  reviewing code.
- **MUST / MUST NOT** are requirements. **SHOULD** is the default; a deviation
  needs a stated reason in `design.md` or the review. **MAY** is permitted.
- Rule statements are requirements. Examples illustrate them; they do not
  prescribe class structures, names, or dependencies.
- Snippets omit `declare(strict_types=1)`, namespace, and `use` statements for
  brevity. Real files contain them.
- All examples use one fictional domain (subscriptions that expire and trigger a
  notice) so they show how the rules work together. The domain does not describe
  this extension.

## Rule Map

| File                  | Topic                                                                            |
|-----------------------|----------------------------------------------------------------------------------|
| `architecture.md`     | Layers, dependency rule, where code belongs                                      |
| `solid-principles.md` | SOLID at real responsibility boundaries                                          |
| `code-design.md`      | Command-query separation, data and control flow, side effects, size, duplication |
| `naming.md`           | Ubiquitous language and naming conventions                                       |
| `error-handling.md`   | Exceptions, catching, logging                                                    |
| `php-and-symfony.md`  | PHP language rules, dependency injection, framework integration, database access |
| `testing.md`          | Unit tests                                                                       |
| `change-scope.md`     | Scope of changes, legacy code, dependencies                                      |

## Precedence

When rules appear to conflict, apply this order and state the decision:

1. Correctness and security
2. Explicit requirements of the user's request or the active OpenSpec change
3. `architecture.md`
4. `solid-principles.md`
5. All other rules

Report a conflict that this order does not resolve instead of choosing silently.

## Existing Code

Code that does not follow these rules is not a template. Do not copy its
structure, naming, or patterns. How to handle it is defined in
`change-scope.md`.
