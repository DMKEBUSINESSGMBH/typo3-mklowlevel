# SOLID at Real Responsibility Boundaries

Apply SOLID to the responsibilities a task actually has. Use the layer
boundaries from `architecture.md` and keep abstractions proportionate to the
problem.

## Single Responsibility

- Each class has one cohesive responsibility and one reason to change.
- Separate domain decisions, application workflow, delivery concerns, and
  infrastructure details. An application service may coordinate several
  operations without implementing their mechanisms.
- Split a class by responsibility, not merely to distribute lines among more
  files.

## Open/Closed

- When requirements contain a real variation that evolves independently, add it
  through an existing extension point: a strategy interface, tagged services
  collected with `#[AutowireIterator]`, or a PSR-14 event.
- Keep finite, cohesive decisions straightforward. A `match` over a small domain
  enum does not by itself require a strategy hierarchy, registry, or plugin
  system.
- Do not build extension points for hypothetical future requirements.

## Liskov Substitution

- Implementations preserve the interface's input, output, invariant, and failure
  contracts.
- Do not silently add filters, change missing-value behavior, swallow failures,
  or require stronger preconditions than the contract allows.
- Use inheritance only when callers can substitute every subtype safely. Prefer
  composition for reusable behavior that does not establish a subtype. Framework
  base classes required at the delivery boundary (for example the Symfony
  console `Command`) are allowed.

## Interface Segregation

- Define interfaces around the operations their consumers need.
- Split an interface when consumers would otherwise depend on methods they never
  use.
- Do not create an interface for every class or a broad generic repository
  merely for consistency. Application services, domain services, mappers, and
  value objects are used as concrete final classes.

## Dependency Inversion

- Domain and application services own the abstractions they require. Adapters
  implement them; `Configuration/Services.yaml` wires them.
- Keep framework-specific database, mail, configuration, and console APIs inside
  their adapters.
- Pure calculations and immutable values are used directly without an interface.
  Preserve required framework signatures at the delivery boundary.

## Verification

Test domain rules with real values, application service contracts with fakes of
their interfaces, and the pure parts of adapters in isolation (see
`testing.md`). Assert
meaningful contracts and failure behavior, not the chosen class structure.
