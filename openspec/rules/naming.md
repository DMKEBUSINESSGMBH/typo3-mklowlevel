# Naming — Ubiquitous Language

Names come from the domain language used in the specs and by the people who use
the software. A name states the purpose of a class or method, not its technical
shape.

## Classes and Namespaces

- Use domain terms from the specs. Use one term per concept across code, specs,
  and documentation.
- MUST NOT use generic class or namespace names: `Util`, `Utils`, `Utility`,
  `Helper`, `Common`, `Shared`, `Misc`, `Manager`, `Base`, `Data`, `Info`. A
  generic name signals that the domain concept has not been identified yet.
- The ban covers these words as a complete name and as a generic suffix
  (`SubscriptionManager`, `MailHelper`, `UserData`). Established TYPO3 terms
  that contain one of them, such as `DataProcessing`, are allowed.
- This applies to code of this extension. Using framework classes with generic
  names (for example `GeneralUtility`) is governed by `php-and-symfony.md`, not
  by this rule.
- Name each kind of class after its role:

| Kind                       | Pattern                       | Example                                                              |
|----------------------------|-------------------------------|----------------------------------------------------------------------|
| Entity, value object, enum | Domain noun, singular         | `Subscription`, `EmailAddress`, `SubscriptionStatus`                 |
| Domain service             | Domain noun + role            | `ExpirationPolicy`                                                   |
| Application service        | Business purpose + `Service`  | `ExpirationService`                                                  |
| Input / result DTO         | Purpose noun                  | `ExpirationReport`                                                   |
| Interface                  | Role + `Interface`            | `ExpirationNoticeSenderInterface`                                    |
| Adapter                    | Technology + interface role   | `DatabaseSubscriptionRepository`, `MailerExpirationNoticeSender`     |
| Mapper                     | Source + `Mapper`             | `SubscriptionRowMapper`                                              |
| Exception                  | What went wrong + `Exception` | `SubscriptionNotActiveException`                                     |
| Entry point                | Operation + mechanism         | `ExpireSubscriptionsCommand`, `ExpireSubscriptionsOnLogoutListener`  |
| Test                       | Class under test + `Test`     | `ExpirationServiceTest`                                              |

- An application service name states its business purpose. Generic names such
  as `SubscriptionService` or `MainService` are not allowed.
- The component namespace provides the context. Class names inside a
  component do not repeat its name (`Subscription\Service\ExpirationService`,
  not `Subscription\Service\SubscriptionExpirationService`).

## Methods

- Commands are verbs (`expire()`, `save()`, `sendExpirationNotice()`).
- Queries start with `get`, `find`, or `calculate` (see `code-design.md` for
  `get*` and `find*` semantics).
- Boolean queries start with `is`, `has`, or `can`.
- Properties are accessed only through accessor methods; there are no public
  properties. Accessors start with `get`, `is`, `has`, or `set` followed by the
  property name (`getUid()`, `getEmail()`, `isActive()`). Methods named exactly
  like a property (`uid()`, `email()`) are not allowed. Setters exist only
  where public setters are permitted (see `architecture.md`).
- Mapper methods start with `to` and name the target (`toSubscription()`).
- This extension provides no static methods and no named constructors (see
  `php-and-symfony.md`).

## Conventions

- Classes, interfaces, enums, enum cases: `PascalCase`. Methods, properties,
  variables: `camelCase`. Constants: `UPPER_SNAKE_CASE`.
- Interfaces end in `Interface`, exceptions in `Exception`, abstract classes
  start with `Abstract`.
- Console command names start with `mklowlevel:` followed by a lowerCamelCase
  verb phrase (`mklowlevel:expireSubscriptions`).
- Avoid abbreviations except established ones (`uid`, `pid`, `url`, `html`).
  Identifiers are named `uid`, as in TYPO3.
- Name variables after their meaning, not their type (`$expiredIds`, not
  `$array` or `$list`).
