# MK Lowlevel

![TYPO3 compatibility](https://img.shields.io/badge/TYPO3-14.3-orange?maxAge=3600&style=flat-square&logo=typo3)
[![Latest Stable Version](https://img.shields.io/packagist/v/dmk/mklowlevel.svg?maxAge=3600&style=flat-square&logo=composer)](https://packagist.org/packages/dmk/mklowlevel)
[![Total Downloads](https://img.shields.io/packagist/dt/dmk/mklowlevel.svg?maxAge=3600&style=flat-square)](https://packagist.org/packages/dmk/mklowlevel)
[![Build Status](https://img.shields.io/github/actions/workflow/status/DMKEBUSINESSGMBH/typo3-mklowlevel/php.yml?maxAge=3600&style=flat-square&logo=github-actions)](https://github.com/DMKEBUSINESSGMBH/typo3-mklowlevel/actions/workflows/php.yml)
[![License](https://img.shields.io/packagist/l/dmk/mklowlevel.svg?maxAge=3600&style=flat-square&logo=gnu)](https://packagist.org/packages/dmk/mklowlevel)


`mklowlevel` is a collection of maintenance commands for TYPO3 CMS.

## Requirements

- TYPO3 CMS 14.3.6 or newer 14.x (`^14.3.6`)
- TYPO3 Scheduler (`^14.3.6`)
- PHP `^8.2`, including required PHP extensions

TYPO3 14.3.6 is the first release that provides
`TYPO3\CMS\Core\Clock\RequestClock`. The Scheduler detection commands use
this PSR-20 clock so that one run reads a single, consistent timestamp taken
at process start.

### Installation
Install TYPO3 via composer.
Maybe you can use our [TYPO3-Composer-Webroot Project](https://github.com/DMKEBUSINESSGMBH/typo3-composer-webroot)

From project root you need to run
```bash
composer req "dmk/mklowlevel"
```

## mklowlevel:deleteFromDatabase

Disables, marks as deleted or permanently deletes matching records. On the CLI,
pass a table and SQL predicate together or select a configured [delete set](#delete-sets).

### Arguments

| Argument | Description |
| --- | --- |
| `table` | CLI only. Table to target when using a free SQL predicate |
| `where` | CLI only. SQL predicate for that table, quoted for the shell |

### Options

| Option | Default | Description |
| --- | --- | --- |
| `--delete-set=NAME` | PHP `null` | Set name. Required in the Scheduler |
| `--connection=NAME` | PHP `null` | Override the table's mapped connection |
| `--mode=MODE` | `soft` | `disable`, `soft`, `hard` |

## mklowlevel:taskFailDetection

Reports failed Scheduler tasks by plain-text email, including task identifiers and error messages.

### Arguments

| Argument | Description |
| --- | --- |
| `receiver` | Required recipient email address |

### Options

| Option | Default | Description |
| --- | --- | --- |
| `--remember-after=SECONDS` | `3600` | Reminder interval in seconds; nonnegative integer |

## mklowlevel:taskFreezeDetection

Reports possibly frozen Scheduler tasks by plain-text email.

### Arguments

| Argument | Description |
| --- | --- |
| `receiver` | Required recipient email address |

### Options

| Option | Default | Description |
| --- | --- | --- |
| `--threshold=SECONDS` | `90` | Maximum task runtime in seconds; integer of at least `10` |
| `--rememberAfter=SECONDS` | `3600` | Reminder interval in seconds; nonnegative integer |

## Delete sets

In the project's deployment-managed `config/system/additional.php`, assign
the entire map of set names to `[table, where]` pairs. Assign `[]` if the
project offers no sets. TYPO3 loads this file after `settings.php`, so the
deployment controls every effective entry.

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets'] = [
    'expired-signups' => ['tx_example_signup', 'confirmed = 0 AND crdate < DATE_SUB(NOW(), INTERVAL 7 DAY)'],
];
```

Use the same name on the CLI, for example
`vendor/bin/typo3 mklowlevel:deleteFromDatabase --delete-set=expired-signups`.
To migrate a Scheduler task, deploy its set, enter the name under
`--delete-set` and clear both `table` and `where`. Keep its schedule, mode and
connection. A task with free arguments fails before writing, including when
cron runs it. The Scheduler resolves the set at each run.

## Development

This Extension is developed with [OpenSpec](https://openspec.dev/),
with help of [TYPO3 Dev Companion](https://typo3.github.io/dev-companion/).

Ensure that you have set up both tools in the project.

With OpenSpec, changes must be integrated by following the same five steps each time.
See [The loop at a glance](https://openspec.dev/docs/quickstart#the-loop-at-a-glance).

To run the quality assurance tools, call `c runqa`.

### Application services

`Database\Service\RecordDeletionService` replaces
`Service\DeleteFromDatabaseService`. Its `execute()` takes one immutable
`Database\Dto\DeletionRequest` containing `table`, `where`, `connectionName`
and `mode`. The latter two default to PHP `null` and
`Database\Enum\DeleteMode::Soft`.
Read the affected count from `Database\Dto\DeletionResult::getAffectedRows()`.
Persistence and TCA access are injected through `RecordWriterInterface` and
`DeletionFieldProviderInterface`, with explicit aliases in
`Configuration/Services.yaml`.

Scheduler detection uses immutable `Scheduler\Dto\DetectionResult` objects.
Each result contains the run timestamp and a list of task entries:
`FailedTask` (UID, identifier, message) or `RunningTask` (UID, identifier,
last start). Its count and UID getters derive their values from that list.
A detector passes the same result instance to its notification sender and
returns it to its command after marker updates succeed.

`Scheduler\Service\FailureDetectionService` replaces
`Service\TaskFailDetectionService`. Its `execute()` takes one
`Scheduler\Dto\FailureDetectionRequest` containing `receiver` and
`rememberAfter` (default `3600`). It orchestrates failure detection through
`TaskFailureDetectionStoreInterface`, `FailureNotificationSenderInterface` and a
PSR-20 clock. Both detector services receive TYPO3's `RequestClock`, which
replaces the former Context date aspect lookup with the same process start
time. Commands log expected application errors once. Their console output
and log message include the message of every underlying cause, rendered by
`Console\ExceptionChainRenderer`.

`Scheduler\Service\FreezeDetectionService` replaces
`Service\TaskFreezeDetectionService` and uses `TaskFreezeDetectionStoreInterface`.
Its `execute()` takes one `Scheduler\Dto\FreezeDetectionRequest` containing
`receiver`, `threshold` (default `90`) and `rememberAfter` (default `3600`).
Its selection returns `RunningTask` read DTOs, which it passes with the
threshold to `FreezeNotificationSenderInterface`.
`Mail\MailerFailureNotificationSender` and
`Mail\MailerFreezeNotificationSender` replace the former
`Service\SchedulerTaskNotificationService`. They own the existing subjects;
`NotificationTextRenderer` formats the entries for the TYPO3 mail transport.

Commands validate and convert their arguments and options before constructing
the input DTOs. DTO fields retain scalar types or the `DeleteMode` enum, which
moved from `Enum\DeleteMode` to `Database\Enum\DeleteMode`. All input DTOs
are immutable and expose their fields through getters.
