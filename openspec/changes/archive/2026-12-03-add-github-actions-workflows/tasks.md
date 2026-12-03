# Tasks

## 1. GitHub PHP checks

- [x] 1.1 Add `php.yml` and verify push, PR, dispatch and Monday UTC triggers.
- [x] 1.2 Set up the four PHP jobs for lint and verify lockfile-free installs.
- [x] 1.3 Wire the QS matrix after lint and verify all six commands per PHP.
- [x] 1.4 Run PHPUnit after QS and verify all four runtimes with TYPO3 14.3.
- [x] 1.5 Verify job dependencies skip later stages when an earlier check fails.

## 2. TER release

- [x] 2.1 Add `release.yml` and check matching and excluded refs from the spec.
- [x] 2.2 Set up Tailor and verify it can build the tagged archive locally.
- [x] 2.3 Wire publishing and verify version and comment with a stubbed upload.
- [x] 2.4 Verify a failed upload gives a failed job and keeps the token secret.
- [x] 2.5 Document setup in README and check the branch, secret and example tag.
