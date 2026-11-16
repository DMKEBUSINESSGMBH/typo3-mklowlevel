# MK Lowlevel

`mklowlevel` is a collection of maintenance commands for TYPO3 CMS.

## Requirements

- TYPO3 CMS 14 (`^14.0`)
- PHP `^8.2`, including required PHP extensions

## mklowlevel:deleteFromDatabase

- Execution directory: TYPO3 installation root

```bash
vendor/bin/typo3 mklowlevel:deleteFromDatabase <table> '<where>' [--connection=NAME] [--mode=soft]
vendor/bin/typo3 help mklowlevel:deleteFromDatabase
```

### Arguments

| Argument | Description |
| --- | --- |
| `table` | Database table name; required, nonblank |
| `where` | Raw SQL condition; required, nonblank, quoted for the shell |

### Options

| Option | Default | Behavior |
| --- | --- | --- |
| `--connection=NAME` | PHP `null` | Omitted: table mapping or `Default`; supplied: named connection |
| `--mode=MODE` | `soft` | `disable`, `soft`, `hard` |

- Both options require a value when supplied.
- Explicit connection: overrides table mapping; unknown or blank names fail.
- `--connection=null`: selects the connection literally named `null`.

### Modes

| Mode | Operation |
| --- | --- |
| `disable` | Set TCA `ctrl.enablecolumns.disabled` field to integer `1` |
| `soft` | Set TCA `ctrl.delete` field to integer `1` |
| `hard` | DELETE matching records; TCA optional |

- Update fields: configured TCA names, including custom names.
- Missing or unusable TCA flag: exception before writing; no fallback field.

### SQL behavior

- `where`: passed verbatim in the selected connection's SQL dialect.
- Table and flag identifiers: quoted; flag value: bound as integer `1`.
- No added visibility, deletion, language, workspace or page filters.
- Matching hidden and deleted records: included. `1 = 1`: all rows.
- One direct UPDATE or DELETE per invocation.
- No DataHandler processing, relation cleanup, cache clearing or confirmation.

### Result

- Success: exit `0`, output `Affected rows: N`; zero affected rows accepted.
- Row count: database-driver result; updates may count changed rather than matched rows.
- Invalid input, configuration or SQL: nonzero exit, exception message.

### Examples

```bash
# Soft delete; mapped connection
vendor/bin/typo3 mklowlevel:deleteFromDatabase tt_content 'pid = 42'

# Disable; explicit connection
vendor/bin/typo3 mklowlevel:deleteFromDatabase tt_content 'pid = 42' --connection=Reporting --mode=disable

# Hard delete; TCA optional
vendor/bin/typo3 mklowlevel:deleteFromDatabase tx_example_log 'created_at < 1700000000' --mode=hard
```
