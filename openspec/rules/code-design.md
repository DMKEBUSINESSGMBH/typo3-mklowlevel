# Code Design — Methods, Data Flow, and Control Flow

A reader understands what a line does from its call site: what it returns, what
it changes, and whether it can stop execution.

## Command-Query Separation

- A **query** returns a value and changes no observable state.
- A **command** changes state. It returns `void` or a value that describes the
  outcome of the same operation (a generated identifier, a report, a count). It
  never returns unrelated data.
- `get*` lookups by identifier or criteria throw when the requested item does
  not exist; `find*` lookups return `null` or an empty list. Getters of
  properties return the property value.
- Methods MUST NOT use by-reference parameters (`&$value`).

## Explicit Data Flow

- Results are return values. A method MUST NOT change the state of objects
  passed as arguments. State changes happen on the receiver through its own
  command methods (`$subscription->expire()`).
- Exception: framework collaborators whose contract is to be changed by the
  callee, for example the console output an entry point writes to, a query
  builder an adapter configures, or a modifier event a listener changes through
  its setters or exposed objects (see `architecture.md`).
- Value objects and DTOs are immutable (`final readonly class`). Derived values
  are new instances, created by `with*()` methods.
- Do not reuse a variable for a different meaning.

## Explicit Control Flow

- Mechanisms compute and return; the caller decides the policy (throw, skip,
  log, branch). Configuration and feature decisions are evaluated by the
  orchestrating code and passed as values.
- The method name tells whether it can throw because of business state:
    - `is*`, `has*`, `can*` return `bool` and never throw for business state.
    - `validate*` returns the found violations; it does not throw.
    - `assert*` and `ensure*` return `void` and throw when the condition fails.
    - Constructors of entities and value objects throw on invalid input.
    - Command methods throw a domain exception when an invariant forbids the
      operation.
- Use guard clauses and early `return`, `continue`, or `throw`. Do not write
  `else` after them. Nesting deeper than two levels inside a method SHOULD be
  refactored.

## Explicit Side Effects

- Persistence, mail, events, logging, file I/O, and external calls are side
  effects. They appear as distinct statements in the application service or
  entry point that triggers them.
- Persist state changes before triggering notifications such as mail. A failed
  notification MUST NOT prevent or roll back the persistence that precedes it.
- A method named after a calculation, query, or check MUST NOT trigger side
  effects.
- Business calculations are pure: same input, same output, no I/O, no clock, no
  randomness, no global state.
- Simple calculations on scalar inputs may remain in the responsible
  application service.
- Extract a domain service only for a cohesive, independently needed
  business responsibility. A calculation alone does not require a
  separate class or Domain namespace.

## Size

- Method bodies SHOULD stay within 20 lines. A body longer than 30 lines signals
  several responsibilities; split it by responsibility.
- Classes SHOULD stay below 200 lines.
- More than four parameters: introduce a value object or input DTO. More than
  five constructor dependencies or ten public methods: check the class against
  Single Responsibility.

## Duplication

- Each business rule, threshold, or concept has exactly one authoritative place,
  for example a predicate on the entity.
- Duplicated knowledge is extracted immediately. Code that only looks similar is
  extracted at the third occurrence, and only when the occurrences change for
  the same reason.
- Do not merge code across layers or contexts because it looks alike. Reuse
  behavior through composition of final classes rather than abstract base
  classes.

## Incorrect

The method name promises a check, but it mutates its argument, reads the clock,
and sends mail.

```php
public function checkExpiry(Subscription $subscription): bool
{
    if ($subscription->expiresAt <= new \DateTimeImmutable()) {
        $subscription->status = SubscriptionStatus::Expired;
        $this->mailer->send($this->noticeFor($subscription));

        return true;
    }

    return false;
}
```

## Correct

The query is pure and receives the time; the command protects its invariant; the
application service triggers the side effects (see `architecture.md`).

```php
final class Subscription
{
    public function __construct(
        private readonly SubscriptionId $uid,
        private readonly EmailAddress $email,
        private readonly \DateTimeImmutable $expiresAt,
        private SubscriptionStatus $status,
    ) {}

    public function isExpiredAt(\DateTimeImmutable $moment): bool
    {
        return $this->status === SubscriptionStatus::Active && $this->expiresAt <= $moment;
    }

    public function expire(): void
    {
        if ($this->status !== SubscriptionStatus::Active) {
            throw new SubscriptionNotActiveException($this->uid);
        }
        $this->status = SubscriptionStatus::Expired;
    }

    // getUid() and getEmail() omitted
}
```
