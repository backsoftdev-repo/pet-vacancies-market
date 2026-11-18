# ADR-015: Using an Anti-Corruption Layer (ACL) for External Systems

**Status:** accepted
**Date:** 2026-09-30

## Context

The catalogue integrates with systems it does not own: the parsing service
publishes portal records as events, exposes the `Portal` registry over REST and
accepts portal update commands. Portal payloads are shaped by the portals
themselves, change without notice and mix several entity types in one message.
Their data model and vocabulary must not leak into the domain model of the
catalogue.

## Decision

Every integration with a foreign system goes through an ACL – a component at
the infrastructure boundary of the application layer:

- **Inbound (events):** the parser's payload is converted into an internal
  shape (DTO), validated, and only then reaches the ingest use case as
  `PortalCandidate` data. Unknown fields are ignored, missing mandatory fields
  produce a validation failure instead of a partial write.
- **Outbound (REST query):** the `Portal` registry is read through a port; the
  adapter maps the remote representation into the catalogue's `Portal`
  reference value object and maps transport errors into internal exceptions.
- **Outbound (commands):** a portal update request is assembled from catalogue
  data through the same port, never from a domain entity directly.

The ACL performs:

- transformation of external data into internal objects (DTOs);
- validation and normalisation;
- mapping of external errors into internal exceptions;
- protocol adaptation (HTTP client, broker consumer).

## Why this decision

- Isolates the domain from the portals' vocabulary and their change frequency.
- Allows replacing the parsing service's contract without touching the domain.
- Simplifies testing: the ACL is mocked at the port, the domain stays pure.

## Alternatives

- **Direct mapping from the broker consumer into aggregates** – rejected: it
  couples the domain to the portal payload and pushes validation into the
  consumer.
- **Schema validation only, no mapping** – rejected: the portal vocabulary
  (their field names, statuses, url formats) would still appear in the domain.
- **Enterprise service bus** – overkill for one external service.

## Consequences

- Every change in the parser's contract updates only the ACL adapter and its
  tests.
- The ACL holds no business logic: normalisation and matching stay in the
  application and domain layers.
- A rejected payload is a first-class outcome: it is logged with its portal and
  external id, and counted in `catalogue_ingest_errors_total`.

## Related artifacts

- `docs/context-map.md` §2 (integrations with the parsing service).
- `docs/domain/bounded-contexts/vacancies-market.md` §4.11 and §5.9
  (`PortalCandidate`, the applied mutation).
