# ADR-018: Domain Event ID (`event_id`) Auto-Generation

**Status:** accepted (implemented together with the outbox publisher, ADR-011)
**Date:** 2026-09-27

## Context

An event envelope carries two identifiers: `event_id` – the identity of the
event instance – and `aggregate_id` – the identity of the aggregate that
produced it. The shortest way to fill `event_id` is to copy the aggregate id,
and that shortcut breaks the infrastructure both guarantees rely on:

- idempotent consumers keep a `processed_events` table keyed by `event_id`
  (ADR-013);
- the outbox releaser relies on a `UNIQUE` `event_id` in `outbox_messages`
  (ADR-011).

An aggregate that emits more than one event – a vacancy that is created and
assigned to a job in one transaction, for instance – would produce events with
the same `event_id`, so deduplication would collapse them into one and the
outbox would reject the second row.

## Decision

`event_id` is generated as a UUIDv4 by the base `DomainEvent` class for every
event instance. `aggregate_id` is supplied separately and identifies the source
aggregate; the two are independent and never equal. The rule is uniform for all
events, including the imported ones produced by the ingest of portal records.

`event_id` means: unique identifier of the concrete event instance.
`aggregate_id` means: identifier of the source aggregate, shared by all events
of that aggregate.

Idempotency of aggregate creation is handled at command receipt (an existence
check and/or `expected_version` validation), **not** through
`event_id == aggregate_id`.

## Why this decision

- Several events of one aggregate stay distinguishable, so `processed_events`
  and the outbox unique index remain correct.
- Consumers deduplicate by the event instance identity, which is stable and
  meaningful regardless of the aggregate's own id.
- No caller-supplied or aggregate-derived id can collide across events of the
  same aggregate.

## Alternatives

- **`event_id == aggregate_id`** — rejected: makes events of one aggregate
  indistinguishable and breaks `processed_events` and the outbox unique index.
- **Caller or command supplies `event_id`** — rejected: leaks the envelope into
  callers and allows collisions and spoofing.
- **Deterministic id from aggregate + sequence** — rejected as
  over-engineered: a UUIDv4 in the base class is simpler and uniform.

## Consequences

- `event_id` and `aggregate_id` are separate fields and must never be compared
  or assumed equal.
- `processed_events` (primary key `event_id`) and the outbox unique index stay
  correct for several events per aggregate.
- The envelope fields belong to the event contract of the service and are
  referred to from [Architecture Overview](../architecture-overview.md) §2.3.

## Related artifacts

- [ADR-011](./adr-011-outbox-pattern.md) – outbox table and releaser.
- [ADR-013](./adr-013-idempotency.md) – deduplication by `event_id`.
- [ADR-012](./adr-012-event-versioning.md) – the rest of the envelope.
