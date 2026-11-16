# Tasks

## 1. Extension package and development dependencies

- [x] 1.1 Define Composer metadata, compatibility, autoloading and `.Build` paths (`composer validate --strict --no-check-publish`).
- [x] 1.2 Create extension metadata, service wiring and preserved empty source/test directories (PHP/YAML parsing and container compilation).
- [x] 1.3 Install PHP 8.2-compatible development tools (local binaries and `composer check-platform-reqs`).
- [x] 1.4 Provide installation documentation and generated-file ignore rules (`composer install` and `git check-ignore`).

## 2. Static quality checks and fixing commands

- [x] 2.1 Configure normal/risky PHP CS Fixer check and fix commands (clean dry runs preserve source).
- [x] 2.2 Configure PHPCS's 120-character limit and PHPMD rules (`test:linelength` and `test:phpmd` pass).
- [x] 2.3 Configure PHPStan level 8 with PHPUnit integration and a local cache (`test:phpstan` passes with the empty production scope recorded).
- [x] 2.4 Configure PHP 8.2/TYPO3 14 Rector check and fix commands (`test:rector` preserves source).
- [x] 2.5 Document the quality scripts and their reporting/fixing distinction (`composer run-script --list` matches `README.md`).

## 3. Unit-test discovery and coverage reporting

- [x] 3.1 Configure package-local PHPUnit discovery and bootstrap (`--list-tests` and `test:phpunit` report the empty suite without a database).
- [x] 3.2 Document optional production coverage, its driver prerequisite and the indicative 80% goal (`test:coverage` records the empty-source limitation).

## 4. Package integration verification

- [x] 4.1 Verify manifest, autoloading and reporting scripts together (successful exits and unchanged source/parent Composer hashes).
- [x] 4.2 Verify compatibility on actual PHP 8.2 (interpreter, platform results and absence of database access recorded in `README.md`).

## 5. PHP and YAML syntax checks

- [x] 5.1 Configure Parallel Lint as a development dependency and `lint:php` command (valid files pass; syntax errors fail without rewriting).
- [x] 5.2 Integrate TYPO3 YAML linting through `lint` into `runqa` (documented scripts, successful checks and unchanged invalid YAML probes).
