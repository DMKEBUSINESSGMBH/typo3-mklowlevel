# MK Lowlevel

`mklowlevel` is a collection of maintenance commands for TYPO3 CMS.
The initial package provides the extension structure and development tooling;
commands are added in subsequent changes.

## Requirements

- TYPO3 CMS 14 (`^14.0`)
- PHP `^8.2` with the extensions required by TYPO3 and the development tools
- Composer 2

## Development setup

Run the following command from the extension root with PHP 8.2 or newer:

```sh
composer install
```

Dependencies are installed in `.Build/vendor`, binaries in `.Build/bin`, and
tool caches and reports in `.Build/var`. The TYPO3 console additionally creates
its runtime cache under `var/cache/`. These generated files are ignored by Git.
Composer resolves dependencies against PHP 8.2 even on newer interpreters.

Production classes belong in `Classes/`, using the `DMK\Mklowlevel\` namespace.
Unit tests belong in `Tests/Unit/`, using `DMK\Mklowlevel\Tests\Unit\`.
Use constructor injection and keep console input/output separate from services.

## Quality checks

Run checks from the extension root after installing the development dependencies:

```sh
composer test
```

This runs the `test:*` checks below except optional coverage. Reporting commands return a
nonzero status on findings and preserve source files. They use the package-local
toolchain and only inspect first-party paths; dependencies, generated files and
the surrounding project are outside their scope.

| Command | Check |
| --- | --- |
| `composer lint:php` | Parallel Lint: PHP syntax in `Classes/`, `Configuration/`, `Tests/` and root PHP configuration files |
| `composer lint:yaml` | TYPO3 `lint:yaml`: YAML syntax under `Configuration/` |
| `composer test:phpcs` | PHP CS Fixer: normal and risky rules, including PSR-12, Symfony style, DMK headers and strict types |
| `composer test:linelength` | PHPCS: maximum PHP line length of 120 characters |
| `composer test:phpmd` | PHPMD: the supplied DMK ruleset |
| `composer test:phpstan` | PHPStan level 8, targeting PHP 8.2 and including PHPUnit integration |
| `composer test:phpunit` | PHPUnit 11: unit tests under `Tests/Unit/` |
| `composer test:rector` | Rector and TYPO3 Rector: PHP 8.2 and TYPO3 14 |

Automatic fixes are separate and should be reviewed before committing:

| Command | Applies |
| --- | --- |
| `composer fix:phpcs` | Normal and risky PHP CS Fixer rules, including strict types |
| `composer fix:rector` | Configured Rector transformations |

`composer lint` runs both syntax checks. `composer runqa` runs automatic fixes,
syntax checks and the test checks in that order. YAML linting uses the package-local
TYPO3 command and needs no running website or database. No separate `yamllint`
installation is required.

## Unit tests and coverage

Tests load `.Build/vendor/autoload.php` through `phpunit-bootstrap.php` and do not
require a running TYPO3 website or database. To inspect test discovery, run:

```sh
php .Build/bin/phpunit --configuration=phpunit.xml --list-tests
```

The initial setup has no production classes or tests: discovery is empty and
`composer test:phpunit` reports `No tests executed!`. Static checks currently
inspect applicable first-party PHP configuration and bootstrap files. A clean
setup check therefore does not demonstrate coverage of command behavior.

Add unit tests for critical logic as production behavior is introduced. Follow
SOLID principles and test observable behavior rather than every implementation
branch. The indicative coverage target is 18%; it is neither a mandatory minimum
nor a maximum.

Optional coverage requires Xdebug or PCOV in the PHP interpreter running Composer:

```sh
composer test:coverage
```

The command enables Xdebug coverage mode for that run. With PCOV, ensure the
extension is enabled. Coverage measures only `Classes/` and writes Clover XML to
`.Build/var/coverage/clover.xml`, alongside the console summary. An empty initial
suite and source scope have no measurable production coverage.
Until production PHP files exist, PHPUnit warns that the coverage filter matches
no files and exits unsuccessfully; no coverage report is produced.

Composer's PHP 8.2 platform setting verifies dependency resolution, not runtime
compatibility. Verify checks on an actual PHP 8.2 interpreter as well, and use
`composer check-platform-reqs` to check the installed dependencies against the
active interpreter and extensions.

## Initial setup verification

Verified on 2026-11-16 with an actual PHP 8.2.35 interpreter, Composer 2.10.3
and Xdebug 3.5.3. Strict Composer validation, optimized autoload generation with
strict PSR checks, all 24 installed platform requirements and `composer test`
passed. `composer lint` also validated five PHP files and one YAML file. Both
syntax checks rejected invalid temporary files without rewriting them; the
verification files were removed afterwards. The reporting commands preserved
first-party files. The line-length
check accepted 120 characters and rejected 121 characters.

PHPUnit discovered zero tests; production classes and measurable coverage are
absent at this stage. The optional coverage run reported the empty filter as
described above. The surrounding project's Composer files remained unchanged,
and verification required no database access.
