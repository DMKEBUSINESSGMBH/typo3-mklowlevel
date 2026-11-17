# Architecture — Roles, Structure, and Dependency Rule

Business rules are independent of TYPO3, Symfony, the database, and the delivery
mechanism. The directory structure follows TYPO3 conventions as used by the
TYPO3 core and established extensions; the dependency rule keeps the domain free
of framework code.

## Roles

Every class has exactly one role. The role determines where the class lives and
what it may depend on.

| Role        | Location                                                                                            | Contains                                                                     | May depend on                                                                     |
|-------------|-----------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------|-----------------------------------------------------------------------------------|
| Domain      | `Domain/Model`, `Domain/Repository`, `Domain/Service`, `Domain/Exception`                           | Entities, value objects, enums, repository interfaces, pure domain services  | PHP built-ins and other Domain code                                               |
| Service     | `Service`, or `<Component>/Service`, `<Component>/Dto`, `<Component>/Exception`, `<Component>/Event` | Application services, their interfaces, input and result DTOs, PSR-14 events | Domain, PSR interfaces (PSR-3, PSR-14, PSR-20)                                    |
| Entry point | `Command`, `Controller`, `EventListener`, `Middleware`, `ViewHelpers`, `Upgrades`, or `<Component>` | Classes TYPO3 or Symfony calls into                                          | Service, Domain types used in service signatures, TYPO3 and Symfony delivery APIs |
| Adapter     | `<Component>`                                                                                       | Implementations of Domain and Service interfaces, mappers                    | Service, Domain, TYPO3, Symfony, vendor packages                                  |

All namespaces start with `DMK\Mklowlevel\`, for example
`DMK\Mklowlevel\Command` or `DMK\Mklowlevel\Domain\Model`.

`<Component>` is a namespace named after a functional component, a technology,
or a TYPO3 integration area, for example `Subscription`, `Persistence`, `Mail`,
`Configuration`, `Backend`, `Scheduler`, or `DataProcessing`. A functional
component is named after the business area it serves (`Subscription`), not
after a single operation of that area (`Expiration`). A component contains the
classes of one such area, grouped by kind in sub-namespaces
(`<Component>/Service`, `<Component>/Dto`, `<Component>/Exception`, ...). It
MAY contain classes of several roles; each class still follows the rules of
its role.

When the extension contains several bounded contexts, a context sub-namespace
MAY be added below a directory (`Domain/Model/Subscription`). Context names come
from the ubiquitous language, never from technical buckets such as `Common`,
`Shared`, or `Core`.

## Dependency Rule

- Dependencies point inward: Entry point → Service → Domain. Adapters implement
  interfaces of Service and Domain.
- Domain MUST NOT reference TYPO3, Symfony, Doctrine, PSR interfaces,
  `$GLOBALS`, superglobals, or any I/O.
- Service MUST NOT reference TYPO3 or Symfony classes.
- Entry points MUST NOT reference adapter classes. They reach adapters only
  through interfaces resolved by dependency injection.
- Adapters MUST NOT make business decisions. They translate between interfaces
  and technology.
- `Configuration/Services.yaml` is the composition root that binds interfaces to
  implementations.

## Domain

- Business rules and invariants live in entities, value objects, and domain
  services.
- Entities have identity and change state only through intention-revealing
  command methods that protect their invariants. They have no public setters.
- Value objects are immutable, validated in their constructor, and compared by
  value.
- Domain services in `Domain/Service` hold pure business rules that belong to no
  single entity.
- Time, randomness, and configuration enter the domain as arguments (for example
  `DateTimeImmutable $now`); domain code never reads them itself.
- Repository interfaces are expressed in domain terms, exist per aggregate, and
  offer only the operations services need. When a method filters in the
  database, its name and docblock state the domain criterion it implements.
- `Domain/Model` contains only persisted entity models owned or explicitly
  extended by this extension.
- `Domain/Model/Dto` contains Dto's used in the domain, 
  like demands for the repository class.
- Reading or updating an existing table does not require an entity model, 
  provided that the extension or the core does not already supply one.
- Individual values remain scalars by default. Validation, units, or
  crossing a method boundary alone do not justify a wrapper class.
- Introduce a DTO when related values form a meaningful data
  structure that needs to be passed together.

## Service

- An application service implements one business operation and exposes it as
  one public method. A small set of operations is allowed only when they change
  for the same reason.
- A service orchestrates: load through interfaces, call domain behavior,
  persist, trigger side effects. Each step is a visible statement.
- Input is scalars, value objects, or one readonly input DTO. Output is domain
  objects, value objects, or a readonly result DTO. Framework objects (requests,
  responses, console output, database rows) never cross this boundary.
- Interfaces for outbound needs beyond domain repositories (sending notices,
  read models) live next to the service that needs them.
- Read-only listings MAY bypass entities through a query interface that returns
  readonly read DTOs.
- Events dispatched by this extension are immutable by default. A modifier
  event (`Modify*Event`) MAY let listeners change designated data, either
  through an explicit setter for that data or through a mutable object the
  event exposes. All other event properties stay readonly; the dispatching
  service reads the changed data from the event after dispatching.

### Placement

- A service lives directly in `Service` only while it is self-contained: it has
  no DTOs, exceptions, interfaces, events, or other supporting classes of its
  own. `Service` has no sub-namespaces such as `Service/Dto` or
  `Service/Exception`.
- As soon as a service needs supporting classes that do not belong to the
  domain, the service and these classes move to a component:
  `<Component>/Service` for the service and its interfaces, `<Component>/Dto`,
  `<Component>/Exception`, `<Component>/Event`, and further kinds as needed.
- Supporting classes that belong to the domain (business concepts, violated
  business rules) go to `Domain` instead.
- Moving a service into a component is part of the change that introduces its
  first supporting class.

## Adapter

- Implements interfaces with TYPO3 and Symfony APIs (`ConnectionPool`, mailer,
  `ExtensionConfiguration`, HTTP client).
- Maps rows and vendor objects to domain objects through dedicated mapper
  services that do nothing but mapping.
- Translates vendor exceptions into the exceptions declared by the interface
  (see `error-handling.md`).
- TCA, `ext_tables.sql`, and Extbase persistence are adapter concerns. Extbase
  models (`AbstractEntity`) MUST NOT be used as domain entities.

## Entry Point

- Thin adapters: read and validate delivery input, call exactly one application
  service, translate its result or expected exceptions into delivery output
  (exit code, response, flash message).
- No business rules, no persistence calls, no vendor I/O beyond the delivery API
  itself.

## Example

```text
Classes/
├── Command/
│   └── ExpireSubscriptionsCommand.php
├── Domain/
│   ├── Exception/SubscriptionNotActiveException.php
│   ├── Model/
│   │   ├── EmailAddress.php
│   │   ├── Subscription.php
│   │   ├── SubscriptionId.php
│   │   └── SubscriptionStatus.php
│   └── Repository/SubscriptionRepositoryInterface.php
├── Mail/
│   └── MailerExpirationNoticeSender.php
├── Persistence/
│   ├── QueryBuilderSubscriptionRepository.php
│   └── SubscriptionRowMapper.php
└── Subscription/
    ├── Dto/ExpirationReport.php
    ├── Exception/NoticeDeliveryFailedException.php
    └── Service/
        ├── ExpirationNoticeSenderInterface.php
        └── ExpirationService.php
```

`ExpirationService` needs a result DTO, an exception, and an interface that are
not part of the domain, so it lives in the `Subscription` component instead of
`Service`.

The application service orchestrates; every side effect is visible:

```php
final class ExpirationService
{
    public function __construct(
        private readonly SubscriptionRepositoryInterface $subscriptions,
        private readonly ExpirationNoticeSenderInterface $noticeSender,
        private readonly ClockInterface $clock,
    ) {}

    public function expireOverdueSubscriptions(): ExpirationReport
    {
        $now = $this->clock->now();
        $expiredIds = [];
        foreach ($this->subscriptions->findActive() as $subscription) {
            if (!$subscription->isExpiredAt($now)) {
                continue;
            }
            $subscription->expire();
            $this->subscriptions->save($subscription);
            $this->noticeSender->sendExpirationNotice($subscription);
            $expiredIds[] = $subscription->getUid();
        }

        return new ExpirationReport($expiredIds);
    }
}
```

The adapter implements the repository interface and delegates mapping:

```php
final class QueryBuilderSubscriptionRepository implements SubscriptionRepositoryInterface
{
    private const TABLE = 'tx_mklowlevel_subscription';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SubscriptionRowMapper $rowMapper,
    ) {}

    public function findActive(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $queryBuilder->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq(
                'status',
                $queryBuilder->createNamedParameter(SubscriptionStatus::Active->value),
            ))
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map($this->rowMapper->toSubscription(...), $rows);
    }

    // save() omitted
}
```

The entry point is a thin adapter around one application service:

```php
#[AsCommand(name: 'mklowlevel:expireSubscriptions', description: 'Expires overdue subscriptions.')]
final class ExpireSubscriptionsCommand extends Command
{
    public function __construct(
        private readonly ExpirationService $expirationService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $report = $this->expirationService->expireOverdueSubscriptions();
        $output->writeln(sprintf('Expired subscriptions: %d', count($report->getExpiredIds())));

        return Command::SUCCESS;
    }
}
```
