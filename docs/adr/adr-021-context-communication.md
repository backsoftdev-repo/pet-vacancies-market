# ADR-021: Communication between Contexts: Queries, Commands and Events

**Status:** accepted
**Date:** 2026-09-30

## Context

The catalogue talks to the parsing service in three different ways and is a
publisher for the rest of the platform. The rule "asynchronous events by
default, synchronous REST only where the caller needs an immediate answer"
([Architecture Overview](../architecture-overview.md) §2.2) alone does not say
which interaction uses which transport, and two cases were open:

- May a context read another context's reference data over the API? The parser
  owns the `Portal` registry, while the catalogue stores sources that reference
  a `Portal` by id.
- How does a context ask another to change an external system? The catalogue
  requests portal updates from the parser, and the portal is slow and
  failure-prone.

## Decision

Classify every cross-context interaction by its nature, then use the matching
transport:

- **Query** – a read of data owned by another context. Use the owner's
  synchronous read API, with a time-boxed cache on the caller side; the caller
  degrades to the cache when the owner is unavailable.
- **Command** – an intent to change state the caller does not own. Use an
  asynchronous RabbitMQ command; the receiver answers with a result event. Use
  synchronous REST only when the caller cannot complete its own request without
  the result.
- **Event** – a fact that already happened. Use asynchronous RabbitMQ events,
  published through the outbox ([ADR-011](./adr-011-outbox-pattern.md)),
  versioned ([ADR-012](./adr-012-event-versioning.md)) and deduplicated by
  `event_id` ([ADR-013](./adr-013-idempotency.md)).

Settled cases:

- `Portal` registry read for `Source` labels: query — synchronous REST read
  plus a TTL cache; the registry stays with its owner and no portal data is
  replicated into the catalogue.
- Portal update request: command — asynchronous, with a result event.
- Parsed portal records: event — the parser publishes, the catalogue owns
  normalisation, matching and the catalogue decision.
- Catalogue changes for the CRM, the learning service and the search index:
  events, published from the outbox.

Additional rules:

- A context never writes another context's aggregates synchronously and never
  shares its database or tables.
- Events state facts, not requests; request/response over events with
  correlation ids is not used where a query or a command fits.
- Every synchronous cross-context call carries a timeout and a circuit breaker,
  and every read of foreign reference data keeps a cache to avoid temporal
  coupling.
- Command and result-event pairs are idempotent: the command carries a key
  (`Idempotency-Key`) and the result an `event_id`.

## Why this decision

- The nature of the interaction, not convention, decides the transport: reads
  that block a request stay synchronous, everything that can be retried or
  buffered is asynchronous.
- Reference data stays in its owning context, so the catalogue never holds a
  partial copy of a registry it does not own.
- Long-running, external-facing work (portal writes) never holds a caller's
  request open, which keeps the synchronous surface small and its latency
  predictable.
- The three-way classification is reviewable: every interaction in the Context
  Map names its kind, so a new integration is checked against the rule instead
  of being decided ad hoc.

## Alternatives

- **All interactions as events** – reference reads would need request/response
  over events or a full replica of the portal registry; rejected: extra state,
  staleness and correlation bookkeeping with no benefit for a small, near
  static list.
- **All interactions as synchronous REST** – rejected: temporal coupling,
  cascading failures and distributed-monolith behaviour; a portal write would
  block a catalogue request.
- **Shared database or distributed transactions** – rejected: it breaks data
  ownership and the service boundary ([ADR-001](./adr-001-microservices.md)).

## Consequences

- The Context Map §2 states the kind (query, command or event) for every
  interaction and is updated when an interaction is added.
- Callers of queries own a cache and its invalidation; owners own the read API
  contract in OpenAPI.
- Commands need a result event, an idempotency key and a timeout on the
  requestor side; the receiving side needs a retry policy and a dead-letter
  path.
- Some flows become eventually consistent by design and are bound by the
  consistency targets of [Technical Requirements](../technical-requirements.md)
  §1.4.

## Related artifacts

- [Context Map](../context-map.md) §2 – the interaction matrix.
- [Architecture Overview](../architecture-overview.md) §2.2 – event-driven
  integration.
- [ADR-005](./adr-005-rabbitmq-broker.md),
  [ADR-011](./adr-011-outbox-pattern.md),
  [ADR-012](./adr-012-event-versioning.md),
  [ADR-013](./adr-013-idempotency.md) – broker, outbox, versioning, idempotency.
- [ADR-015](./adr-015-acl.md) – anti-corruption layer for external systems.
