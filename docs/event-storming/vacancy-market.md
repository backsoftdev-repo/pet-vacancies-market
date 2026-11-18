# Event Storming: Vacancy Management

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

> **Related documentation:** [Glossary](../glossary.md) |
> [Context Map](../context-map.md) |
> [Architecture Overview](../architecture-overview.md) |
> [Bounded Context](../domain/bounded-contexts/vacancies-market.md) |
> [README](../README.md)

The command/event flow of this context is not designed yet. Aggregates, entities
and business rules are canonical in the bounded context file
[Vacancy Management](../domain/bounded-contexts/vacancies-market.md) §4-§5;
context relationships are fixed in the [Context Map](../context-map.md).

When the flow is designed, this file documents it: `Commands`, `Domain events`,
`Integration messages` (in/out), `Aggregates` and `Business rules`. The event
envelope (version, `event_id`) is already fixed by
[ADR-012](../adr/adr-012-event-versioning.md) and
[ADR-018](../adr/adr-018-event-id-generation.md).
