# Design

## Context

- TYPO3 14.3's console application runs the command with `ArgvInput`.
  Its native Scheduler task calls the same command with `ArrayInput`, even
  when cron starts the Scheduler. The standard form reads the command's
  argument descriptions directly.

## Goals / Non-Goals

- Enforce input-source permissions at the command entry point. Pass a
  fully resolved `DeletionRequest` to the existing deletion service.
- Keep the standard Scheduler form. Mark both argument descriptions
  “CLI only. Use --delete-set in the Scheduler.”

## Decisions

- Admit the raw positional pair only in the CLI SAPI with the concrete
  `ArgvInput` used by TYPO3's direct console entry point. All other input
  paths require a set. A CLI process can run the Scheduler, and a direct
  CLI call can be non-interactive, so neither signal alone identifies it.
- Validate the input form before calling the deletion service. A set name
  and either nonblank positional value conflict. Treat blank Scheduler fields
  as absent. Use trimming to detect blanks and preserve the original SQL.
- Read the effective `deleteSets` map through a configuration adapter and
  look up one literal key. Map the selected two-string list to a typed table
  and predicate. Bind the read-only interface in `Configuration/Services.yaml`.
  Task data supplies only the name, mode and connection for a valid run.
- Assign the whole map in the deployment-owned `config/system/additional.php`,
  including an empty array for installations with no sets. TYPO3 loads this
  after `settings.php`. Replacing the map prevents backend settings from
  contributing keys. Omit `ext_conf_template.txt` and backend write handlers.

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets'] = [
    'expired-signups' => ['tx_example_signup', 'confirmed = 0 AND expired = 1'],
];
```

## Risks / Trade-offs

- A Scheduler administrator can request `hard` on any configured connection.
  Set definitions must target records appropriate for this delegated access.
- The input distinction depends on the TYPO3 console and Scheduler entry
  points. Exercise direct, non-interactive CLI input and Scheduler input with
  a recording writer. Symfony's `CommandTester` itself uses `ArrayInput`:
  supplement its Scheduler cases with the concrete direct input in unit tests.

## Migration Plan

- For each existing raw task, deploy a reviewed set and replace the saved
  positional values with the set name. Preserve its mode, connection and
  schedule. Unconverted tasks fail on their next execution.
- If reverting to a release without set support, disable affected tasks before
  rollback. That release accepts raw Scheduler input again.
