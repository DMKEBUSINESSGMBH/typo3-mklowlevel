# Spec Delta

## MODIFIED Requirements

### Requirement: Supported runtime versions

The extension SHALL support TYPO3 `^14.3.6` and PHP `^8.2`, including runtime
compatibility with PHP 8.2. TYPO3 releases before 14.3.6 MUST be rejected.

#### Scenario: Installation on the minimum supported PHP version

- **WHEN** Composer resolves the extension on PHP 8.2 with TYPO3 14.3.6
- **THEN** its runtime constraints permit installation

#### Scenario: TYPO3 14 release before the minimum version

- **WHEN** Composer resolves the extension alongside TYPO3 14.3.5 or older
- **THEN** its TYPO3 constraint rejects the combination

#### Scenario: Unsupported TYPO3 major

- **WHEN** Composer resolves the extension alongside TYPO3 13 or 15
- **THEN** its TYPO3 constraint rejects the combination
