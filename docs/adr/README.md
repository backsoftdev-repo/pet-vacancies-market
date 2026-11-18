# ADR Index

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

Architecture Decision Records capture the service's architectural choices and
their rationale — one file per decision. Platform-wide decisions (broker choice,
service decomposition) are recorded here only as far as they shape this
service.

| ADR | Decision | File |
| --- | --- | --- |
| 001 | Service decomposition of the platform | [adr-001-microservices.md](./adr-001-microservices.md) |
| 005 | Choosing RabbitMQ as the message broker | [adr-005-rabbitmq-broker.md](./adr-005-rabbitmq-broker.md) |
| 008 | Deployment and migrations strategy | [adr-008-deployment-migrations.md](./adr-008-deployment-migrations.md) |
| 011 | Outbox pattern for reliable event publication | [adr-011-outbox-pattern.md](./adr-011-outbox-pattern.md) |
| 012 | Event versioning policy | [adr-012-event-versioning.md](./adr-012-event-versioning.md) |
| 013 | Idempotency of event and request processing | [adr-013-idempotency.md](./adr-013-idempotency.md) |
| 015 | Anti-corruption layer for external systems | [adr-015-acl.md](./adr-015-acl.md) |
| 017 | Aggregate creation and hydration (domain ↔ Eloquent) | [adr-017-aggregate-creation-and-hydration.md](./adr-017-aggregate-creation-and-hydration.md) |
| 018 | Domain event id (`event_id`) auto-generation | [adr-018-event-id-generation.md](./adr-018-event-id-generation.md) |
| 021 | Communication between contexts: queries, commands, events | [adr-021-context-communication.md](./adr-021-context-communication.md) |

## 1. How to add an ADR

1. Take the next free number (currently `022`).
2. Create `adr-022-<short-slug>.md` with sections in a fixed order: Context,
   Decision, Why this decision, Alternatives, Consequences, Related artifacts.
3. Add a row to the table above.
