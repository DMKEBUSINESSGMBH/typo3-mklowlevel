# Design

## Context

- Both reference branches define `php-lint`, `php-qs`, `php-unit` and a
  separate TER release workflow. Only `mksanitizedparameters` enables
  manual dispatch. `mklog` runs the aggregate lint command and uses a
  current Ubuntu runner and `GITHUB_OUTPUT` for releases. [mklog] [params]
- This library ignores `composer.lock`, pins Composer's PHP platform to
  8.2.0, and loads tools from `.Build/`. Its unit suite needs no site.

## Goals / Non-Goals

- Keep Composer scripts as the entry points for both local and hosted QA.
- Keep release credentials and release tooling in the publishing workflow.
  GitHub Release assets and Packagist publishing are outside its scope.

## Decisions

- Use `.github/workflows/php.yml` with the three reference job IDs and
  their `needs` edges. Include `workflow_dispatch` and the common cron
  `30 6 * * 1`. Use `composer lint` to cover both PHP and TYPO3 YAML.
- Use the reference Ubuntu/PHP setup with intl, mbstring, json, zip and
  curl. In each job, run `composer validate --strict`, cache Composer's
  download directory by PHP version and the hash of `composer.json`, then
  run a noninteractive `composer install` with development dependencies.
  The lockfile hash used by the references is empty on a fresh clone here.
- Keep the declared core and Scheduler requirements during installation.
  The references replace core to test two TYPO3 majors. Here the package
  requires both packages at `^14.3.6`. Keep the 8.2.0 resolution floor and
  run `composer check-platform-reqs` against each actual matrix runtime.
- Run one `php-qs` job per PHP version and Composer reporting command.
  Use the existing `test:linelength` in addition to the reference checks.
  `runqa` invokes source fixers, so it is unsuitable for review checks.
  Use `composer test:phpunit` with `fail-fast: false` in the unit matrix.
- Run `composer test:phpcompatibility` from the prerequisite change
  `add-phpcompatibility` as a quality matrix entry.
- Use `.github/workflows/release.yml` with the reference tag filter
  `v[0-9]+.[0-9]+.[0-9]+`. The release runs independently of PHP CI.
  Check out the tag, strip the leading `v` from `GITHUB_REF_NAME`, and
  pass the version and a comment identifying it to `tailor ter:publish`.
  Tailor reads the extension key from the tagged `composer.json`.
- Use `ubuntu-latest` and PHP 8.2 for publishing. Both references run
  Tailor on PHP 7.4, while Tailor 2 requires PHP 8.2 or newer. Install
  Tailor 2 globally, resolve its binary from Composer's global bin
  directory and expose `TYPO3_API_TOKEN` only to the publish step. [Tailor]

## Risks / Trade-offs

- A moving dependency graph can break a clean install → the scheduled
  matrix exercises the same dependency resolution as a fresh checkout.
- A tag can disagree with the packaged version → the maintainer prepares
  matching versions in `ext_emconf.php` and `extra.typo3/cms.version`
  before tagging. Check the tagged archive locally during verification.

## Migration Plan

- Land the workflows on the GitHub default branch so scheduled and manual
  runs are available. Verify the PHP jobs on the first hosted run.
- Before the first intended release, configure the GitHub Actions secret
  `TYPO3_API_TOKEN` with TER write access to the registered `mklowlevel`
  key. Validate the tag and Tailor arguments offline with a test double.
- To suspend future uploads, disable the TER workflow in GitHub Actions.

[mklog]: https://github.com/DMKEBUSINESSGMBH/typo3-mklog/tree/14.3
[params]:
  https://github.com/DMKEBUSINESSGMBH/typo3-mksanitizedparameters/tree/14.3
[Tailor]: https://packagist.org/packages/typo3/tailor
