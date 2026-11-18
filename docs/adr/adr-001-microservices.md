# ADR-001: Service Decomposition of the Platform

**Status:** accepted
**Date:** 2026-09-27

## Context

The platform must scale to 50,000 concurrent users, support independent
development of its capabilities (catalogue, AI, learning) and let each
capability be owned by one team, one repository and one database. The vacancy
catalogue is read-heavy, keeps a stable schema and has no requirement to be
released together with the AI or CRM features.

## Decision

The platform is split into independently deployable services, each with its own
database, repository and pipeline. This repository is one of them: **Vacancies
Market**, the owner of the vacancy catalogue (bounded context
[Vacancy Management](../domain/bounded-contexts/vacancies-market.md)).

Its neighbours are separate services with their own repositories:

- the parsing service, which produces the portal records the catalogue ingests
  and owns the `Portal` registry;
- the CRM and the learning service, which consume catalogue change events;
- the frontend, which reads the catalogue over REST.

Contracts between them – [Context Map](../context-map.md).

## Why this decision

- Independent scaling: the catalogue is read-heavy and scales out without the
  AI or CRM services.
- Independent releases: a change in the AI stack never redeploys the catalogue.
- Clear separation by bounded contexts (DDD): one aggregate set per service,
  one data owner per fact.
- Technological freedom: the catalogue uses PHP and Laravel, the AI service
  needs another stack.

## Alternatives

- Modular monolith – simpler to develop, but couples the release cadence of the
  catalogue to the AI stack and gives no independent scaling of the read path.
- Serverless (FaaS) – unsuitable for long-running parsing and AI workloads and
  for transactions over several aggregates.
- Sharing one database between the catalogue and its consumers – rejected: it
  removes the data ownership boundary and brings the coupling back.

## Consequences

- Distributed consistency: catalogue changes reach consumers eventually, so
  the UI must show pending states (targets – Technical Requirements §1.4).
- A message broker is required (RabbitMQ – ADR-005) and consumers must be
  idempotent (ADR-013).
- Cross-service calls happen only through APIs and events, never through a
  shared table.
- Operational overhead: one pipeline, one migration stream and one set of SLO
  alerts per service.

## Related artifacts

- ADR-005 (RabbitMQ).
- ADR-008 (deployment and migrations).
- `docs/architecture-overview.md` §1 (stack).
- `docs/context-map.md` §2 (interactions).
