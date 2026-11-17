# PHP, Dependency Injection, and Framework Integration

TYPO3 builds on Symfony components. Symfony conventions for dependency
injection, console commands, and event listeners apply unless TYPO3 documents a
different mechanism.

## PHP Language

- Every PHP file starts with `declare(strict_types=1);`.
- Use only language features available in the minimum PHP version declared in
  `composer.json`.
- Declare parameter, return, and property types everywhere. Use `mixed` only
  when a value is genuinely untyped. Document array shapes with generics
  (`list<Subscription>`, `array<string, int>`).
- Classes are `final` unless they are designed for inheritance. Value objects
  and DTOs are `final readonly class`.
- Use constructor property promotion, enums for fixed value sets, `match`
  instead of `switch`, named arguments for boolean or optional parameters, and
  first-class callable syntax (`$this->mapper->toSubscription(...)`).
- Associative arrays do not carry structured data across method boundaries. Map
  them to value objects or DTOs at the edge where they enter (database rows,
  request bodies, configuration).
- No `@`, `eval()`, `extract()`, or dynamic property access.

## No Static Code of Our Own

- This extension provides no static methods, static properties, classes used
  only statically, or global functions. This includes named constructors and
  static factories on entities, value objects, DTOs, and exceptions.
- Exception: a method MAY be static when a parent class, an implemented
  interface, or the framework requires it to be static, for example when it
  overrides or implements a static method of the parent or interface, or for
  PHPUnit data providers (see `testing.md`). Such a method contains no logic
  beyond fulfilling that contract.
- Calling static methods of existing PHP, TYPO3, or library classes is allowed
  (for example `BackedEnum::from()`, `DateTimeImmutable::createFromFormat()`,
  `MathUtility::canBeInterpretedAsInteger()`). The dependency rule of the
  calling role still applies, and services are still never created through
  static calls (see below).

## Object Creation and Dependencies

- Entities, value objects, DTOs, exceptions, and framework value objects (for
  example a mail message) are created with `new` and their constructor.
- Every other class of this extension is a service: a shared, private instance
  managed by the dependency injection container. Services are never created
  with `new`, `GeneralUtility::makeInstance()`, or a service locator; the
  container is never injected; services are not declared `public: true` or
  `shared: false`.
- Exception: an adapter MAY use `GeneralUtility::makeInstance()` to create a
  class that is not our own and that dependency injection does not provide,
  for example a non-shared core class needed fresh per operation such as
  `DataHandler`.
- Services receive their dependencies through the constructor as
  `private readonly` properties.
- Read the current time through a PSR-20 `ClockInterface`, never through
  `time()` or `new \DateTimeImmutable()` without an argument. Log through PSR-3
  and dispatch events through PSR-14.
- Access `$GLOBALS`, superglobals, and TYPO3 configuration only inside dedicated
  adapters. Prefer TYPO3 APIs (`ExtensionConfiguration`,
  `Context`, request attributes) over `$GLOBALS`.
- Every package used directly in code is declared in `composer.json`; do not
  rely on transitive dependencies.

## Service Configuration

- `Configuration/Services.yaml` uses `autowire: true`, `autoconfigure: true`,
  and `public: false` and loads `Classes/` as a resource.
- Every interface of this extension has an explicit alias to its implementation:

```yaml
DMK\Mklowlevel\Domain\Repository\SubscriptionRepositoryInterface:
    alias: DMK\Mklowlevel\Persistence\QueryBuilderSubscriptionRepository
```

- Configuration values are injected as typed values (`#[Autowire]`,
  Services.yaml arguments) or provided by an adapter that returns a readonly
  configuration value object. Domain and application services never read
  configuration themselves.
- Services are stateless. Do not keep per-call state in properties of shared
  services.
- Exception: classes that TYPO3 manages as stateful by design, such as Extbase
  controllers and Fluid ViewHelpers, keep the state and registration their
  framework contract requires. The extension does not use them at present.

## Framework Integration

- Register entry points with framework attributes where available
  (`#[AsCommand]`, `#[AsEventListener]`); otherwise use the tags documented by
  TYPO3.
- One entry point class per console command, controller action group, or event
  listener.
- Collect variants of an extension point with tagged services and
  `#[AutowireIterator]` instead of branching on types.
- Framework base classes and signatures required by TYPO3 or Symfony are kept as
  they are; adapt them at the entry point instead of letting them leak inward.

## Database Access

- Database access happens only in adapters, through `ConnectionPool` and the
  TYPO3 `QueryBuilder`.
- Values enter queries only through `createNamedParameter()` with an explicit
  `Connection::PARAM_*` type. Raw SQL fragments from input are allowed only
  where a spec defines them as part of the contract, for example the `where`
  argument of `mklowlevel:deleteFromDatabase`.
- Each query states its restrictions explicitly: it keeps the default
  restrictions, removes them, or adds specific ones. The spec defines which
  records the query covers (deleted, hidden, workspace, language).
- Destructive commands SHOULD provide a safeguard defined in their spec, for
  example a dry run, an explicit confirmation, or a non-destructive default
  mode. Documented contracts of existing commands are preserved.
