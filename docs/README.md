# Vacancies Market – Documentation

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

Documentation of the Vacancies Market service – the vacancy catalogue of a
job-search platform, written in PHP 8.5 on Laravel 13.

## Where the service fits

The service is one part of a larger platform whose other parts are owned by
other teams and repositories. Its neighbours:

- **Parsing service (external)** publishes new and changed portal records and
  owns the `Portal` registry that the catalogue references by id.
- **Frontend (external)** reads the public catalogue through the REST API.
- **Other platform services (external)** consume catalogue change events.

The rules of those integrations and the owner of every piece of data they move
are fixed in the [Context Map](./context-map.md). Everything else in this
repository concerns this service only.

## Documentation

| File / Folder | Content |
| --- | --- |
| [Architecture Overview](./architecture-overview.md) | Stack, Clean Architecture layers, event-driven integration, delivery |
| [Technical Requirements](./technical-requirements.md) | NFR, SLO, capacity, security, API conventions, observability |
| [Context Map](./context-map.md) | Integrations with the parsing service and the frontend |
| [Glossary](./glossary.md) | Ubiquitous Language of the vacancy catalogue |
| [Bounded Context](./domain/bounded-contexts/vacancies-market.md) | Responsibilities, user stories, invariants, aggregates and their fields |
| [Database Schema](./domain/erd.md) | ERD of the 13 tables, aggregate mapping and storage decisions |
| [Event Storming](./event-storming/vacancy-market.md) | Commands, events and integration messages of the context |
| [OpenAPI](./api/vacancies-market/openapi.yaml) | REST contract of the read API |
| [C4 diagrams](./c4/README.md) | Component diagram of the service, rendered to SVG and PNG |
| [ADR](./adr/README.md) | Architectural decisions (outbox, event versioning, idempotency, ACL, aggregate design) |

## Documentation as Code

The documents are plain Markdown/YAML. `make test-md` lints them with
`markdownlint` (`.markdownlint.json`) and runs as a separate CI step
(`.github/workflows/ci.yml`).
