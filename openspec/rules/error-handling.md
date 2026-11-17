# Error Handling — Typed Exceptions, Handled Once

Exceptions signal that an operation cannot fulfil its contract. They are typed,
carry context, keep their cause, and are handled in exactly one place.

## When to Throw

- Throw for violated preconditions, broken invariants, and failed infrastructure
  operations.
- Expected alternative outcomes are return values: `null` or an empty list from
  `find*`, a result DTO containing violations.

## Exception Types

- Each role declares its own specific exceptions:
    - Domain exceptions live in `Domain/Exception`, describe violated business
      rules, and extend `\DomainException`.
    - Service exceptions live in `<Component>/Exception`, describe the failure
      of an interface or operation, and extend `\RuntimeException`.
    - Adapters throw only the exceptions declared by the interface they
      implement.
- Do not throw generic `\Exception`, `\RuntimeException`, or `\LogicException`
  directly. Create a specific exception class.
- The exception's constructor takes typed context (IDs, value objects, the
  previous exception) and builds the message and code itself. Exceptions have
  no static factory methods.
- Every exception has a unique integer code: the Unix timestamp at the time the
  code is written (TYPO3 convention).
- Messages contain identifying context (IDs, names of the operation) but MUST
  NOT contain passwords, tokens, or personal data.

## Where to Catch

Catch only where the failure can be handled:

- **Adapters** catch vendor exceptions and rethrow the interface's exception
  with the original as `previous`.
- **Application services** catch only when the specified business flow defines
  a recovery, for example continuing with the next item and reporting the
  failure in the result.
- **Entry points** catch expected application and domain exceptions and
  translate them into delivery output (exit code, response, flash message).
- `catch (\Throwable)` and `catch (\Exception)` are allowed only at an entry
  point whose framework does not already handle uncaught exceptions.
- Never leave a catch block empty. Never use the `@` operator.
- Use `finally` for cleanup that must always run.

## Logging

- Log an exception once, where it is handled. Do not log and rethrow.
- Use a PSR-3 `LoggerInterface` with message placeholders and a context array;
  pass the exception under the `exception` key.
- Domain code never logs.

## Example

The adapter translates the vendor failure into the interface's exception:

```php
final class MailerExpirationNoticeSender implements ExpirationNoticeSenderInterface
{
    public function __construct(private readonly MailerInterface $mailer) {}

    public function sendExpirationNotice(Subscription $subscription): void
    {
        $notice = (new Email())
            ->to($subscription->getEmail()->getValue())
            ->subject('Your subscription has expired')
            ->text('Your subscription has expired.');
        try {
            $this->mailer->send($notice);
        } catch (TransportExceptionInterface $exception) {
            throw new NoticeDeliveryFailedException($subscription, $exception);
        }
    }
}

final class NoticeDeliveryFailedException extends \RuntimeException
{
    public function __construct(Subscription $subscription, ?\Throwable $previous = null)
    {
        parent::__construct(
            sprintf('Expiration notice for subscription %d could not be delivered', $subscription->getUid()),
            1794873600,
            $previous,
        );
    }
}
```

The entry point handles the expected failure, logs it once, and maps it to an
exit code:

```php
protected function execute(InputInterface $input, OutputInterface $output): int
{
    try {
        $report = $this->expirationService->expireOverdueSubscriptions();
    } catch (NoticeDeliveryFailedException $exception) {
        $this->logger->error('Expiration notice delivery failed', ['exception' => $exception]);
        $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

        return Command::FAILURE;
    }
    $output->writeln(sprintf('Expired subscriptions: %d', count($report->getExpiredIds())));

    return Command::SUCCESS;
}
```
