# Design

## Package architecture

- Map `DMK\Mklowlevel\` to `Classes/` and `DMK\Mklowlevel\Tests\` to `Tests/`.
- Register private services through `Configuration/Services.yaml` with autowiring and autoconfiguration; use constructor injection.
- Declare version `0.1.0` and empty `extra.typo3/cms.Package.providesPackages` metadata to avoid TYPO3's legacy manifest fallback.

## Development architecture

- Resolve dependencies with `config.platform.php: 8.2.0`; use PHPUnit 11 and a compatible TYPO3 testing framework instead of inheriting the parent toolchain.
- Isolate dependencies and binaries in `.Build/vendor` and `.Build/bin`; keep tool caches/reports in `.Build/var` and ignore TYPO3's `var/cache/`.
- Limit tools to explicit first-party source, test and applicable root configuration paths.
- Run normal/risky PHP CS Fixer configurations together in `test:phpcs` and `fix:phpcs`; keep reporting commands in dry-run mode.
- Expose syntax checks through `lint`, non-coverage checks through `test` and explicit fixes through `fix`; compose them in `runqa`.
- Reuse the package-local TYPO3 `lint:yaml Configuration` command rather than installing another YAML tool.
- Target PHP 8.2 and TYPO3 14 in Rector independently of the active interpreter.
- Load the package-local autoloader through `phpunit-bootstrap.php`; discover `Tests/Unit/` without site or database bootstrap and measure only `Classes/`.
