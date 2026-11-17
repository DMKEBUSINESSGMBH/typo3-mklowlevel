# MK Lowlevel

`mklowlevel` is a collection of maintenance commands for TYPO3 CMS.

## Requirements

- TYPO3 CMS 14 (`^14.0`)
- TYPO3 Scheduler (`^14.0`)
- PHP `^8.2`, including required PHP extensions

## mklowlevel:deleteFromDatabase

Disables, marks as deleted or permanently deletes database records matching an SQL condition.

### Arguments

| Argument | Description |
| --- | --- |
| `table` | Required database table name |
| `where` | Required SQL condition; quote for the shell |

### Options

| Option | Default | Description |
| --- | --- | --- |
| `--connection=NAME` | PHP `null` | Database connection; omitted: TYPO3 table mapping or `Default` |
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

## Development

This Extension is developed with [OpenSpec](https://openspec.dev/), 
with help of [TYPO3 Dev Companion](https://typo3.github.io/dev-companion/).

Ensure that you have set up both tools in the project. 
With OpenSpec, changes must be integrated by following the same five steps each time.
See [The loop at a glance](https://openspec.dev/docs/quickstart#the-loop-at-a-glance).

To run the quality assurance tools, call `c runqa`.
