# Testing — Unit Tests Only

This project uses unit tests only. Tests run without a database, without a TYPO3
bootstrap, and without network or file system access. The architecture keeps
decisions in code that can be tested this way.

## Scope

- Tests live in `Tests/Unit/` and mirror the `Classes/` structure. Test fakes
  live in `Tests/Unit/Fixture/`.
- No functional, integration, or acceptance tests.
- Code changes include focused tests for critical behavior they add or change.
  80% coverage is an indicative target, not a gate.

## What to Test per Layer

| Role        | How                                                                                                                                                                   |
|-------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Domain      | Every business rule and invariant with real values. No test doubles.                                                                                                  |
| Service     | Service contracts with fakes of their interfaces. Mocks with expectations only to verify that an outbound command was issued.                                         |
| Adapter     | Mappers, exception translation, and built database queries (see below). Calls into the mailer or HTTP client are not tested, so adapters MUST stay free of decisions. |
| Entry point | Input handling and result-to-output mapping, for console commands with Symfony's `CommandTester`, using a real service built from fakes.                              |

### Database Queries

- A unit test verifies each query an adapter builds: table, selected fields,
  conditions, named parameters with their types, restrictions, and the
  executed statement type.
- The TYPO3 database classes (`ConnectionPool`, `QueryBuilder`,
  `ExpressionBuilder`) are replaced by test doubles for this purpose. The test
  does not execute SQL.

## Test Doubles

- Never mock final classes. Application services, domain services, and mappers
  are final and concrete; tests construct the real class and replace only the
  interfaces it depends on.
- Prefer small hand-written fakes for interfaces
  (`InMemorySubscriptionRepository`, `RecordingExpirationNoticeSender`) over
  configured mocks.
- Time is fixed through a fake PSR-20 clock. Tests never depend on the real
  time, random values, or execution order.

## Test Design

- One behavior per test, structured as Arrange, Act, Assert.
- Use PHPUnit attributes (`#[Test]`, `#[DataProvider]`) and method names that
  describe the behavior (`expireThrowsWhenSubscriptionIsNotActive`).
- Use data providers for variants of the same behavior. Tests contain no loops
  or conditionals.
- Assert observable contracts (return values, recorded interface calls, thrown
  exceptions) rather than internal structure.
- Call assertions and expectations on the instance: `$this->assertSame()`,
  `$this->once()`, never `self::` or `static::`.
- Build test objects with private instance helper methods in the test class or
  with fakes, never with static factories. Data provider methods are static
  because PHPUnit requires it (see the exception in `php-and-symfony.md`).
- Use plain `PHPUnit\Framework\TestCase`. Use the TYPO3 testing framework's
  `UnitTestCase` only when TYPO3 global state must be reset.

## Example

```php
final class ExpirationServiceTest extends TestCase
{
    #[Test]
    public function expireOverdueSubscriptionsExpiresOnlyOverdueOnesAndSendsNotices(): void
    {
        $now = new \DateTimeImmutable('2026-01-31 12:00:00');
        $overdue = $this->createActiveSubscription(1, $now->modify('-1 day'));
        $current = $this->createActiveSubscription(2, $now->modify('+1 day'));
        $noticeSender = new RecordingExpirationNoticeSender();
        $service = new ExpirationService(
            new InMemorySubscriptionRepository([$overdue, $current]),
            $noticeSender,
            new FixedClock($now),
        );

        $report = $service->expireOverdueSubscriptions();

        $this->assertEquals([new SubscriptionId(1)], $report->getExpiredIds());
        $this->assertSame([$overdue], $noticeSender->getNotifiedSubscriptions());
    }

    private function createActiveSubscription(int $uid, \DateTimeImmutable $expiresAt): Subscription
    {
        return new Subscription(
            new SubscriptionId($uid),
            new EmailAddress(sprintf('subscriber%d@example.org', $uid)),
            $expiresAt,
            SubscriptionStatus::Active,
        );
    }
}
```
