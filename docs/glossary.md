# Glossary (Ubiquitous Language)

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

Domain terms of the vacancy catalogue, used in code, API and documentation.
Service-level and infrastructure terms live in their owner documents
([Architecture Overview](architecture-overview.md),
[Technical Requirements](technical-requirements.md), [ADR](adr/)).

| Term | Description |
| --- | --- |
| **ACL (Anti-Corruption Layer)** | Pattern that protects the context from an external system: converts its data and errors into internal objects (the parsing service and the portals it reads). |
| **Aggregate** | Cluster of entities and value objects changed only through its root; the unit of consistency and transactions. |
| **Aggregate Version** | `version` field of a root aggregate, increased on every update; used for optimistic locking (`expected_version`). |
| **Application Layer** | Clean Architecture layer holding use cases and commands; coordinates domain objects and performs access checks. |
| **Bounded Context** | Explicit boundary of a domain model. This repository is the **Vacancy Management** context; the platform has three more (AI & Parsing, Job Search & CRM, Learning Management) owned by other services. |
| **Clean Architecture** | Layering independent of external frameworks: Presentation → Application → Domain, with Infrastructure behind ports. |
| **Content** | Text content of a source (description). Entity of `Source`. |
| **CQRS** | Command Query Responsibility Segregation: read and write models are separated. |
| **Data Ownership** | Each service is the single source of truth for its aggregates; other contexts reference them by id only. |
| **Domain Event** | Fact that happened in the domain and is published by its context for subscribers; versioning and idempotency – ADR-012 and ADR-013. |
| **Domain Layer** | Clean Architecture layer holding entities, aggregates, value objects and invariants. |
| **Employer** | Company that owns vacancies and interviewers. Root aggregate. |
| **Entity** | Domain object with identity that is not a root aggregate; lives inside an aggregate (`Interviewer`, `Source`). |
| **EntityMapping** | Link between a catalogue entity (`Source`, `Employer` or `Interviewer`) and its record on an external portal. |
| **Event Storming** | Method for modelling a domain: aggregates, entities and business rules. |
| **Eventual Consistency** | Consistency model between contexts with an allowed delay (p95 ≤ 2 s, p99 ≤ 5 s). |
| **Interviewer** | Representative of an employer. Child entity of `Employer`. |
| **Job** | Occupation in the vacancy catalogue. Reference entity; the job seeker's desired-jobs list references it by id (read from another context). |
| **Location** | Country, region, city or unification of countries. Reference entity. |
| **Portal** | External job portal (LinkedIn, Djinni). Lookup entity owned by the parsing service and referenced by `Source` by id. |
| **PortalCandidate** | Normalized portal record awaiting a catalogue decision (create / update / merge / close). Aggregate. |
| **Reference entity (lookup)** | Entity that serves as a dictionary for other aggregates (`Job`, `Requirement`, `Portal`, `Location`). |
| **Requirement** | Requirement of a vacancy or job. Reference entity. |
| **Source** | Provenance of a vacancy: portal, external id and url, title, publication date. Entity of `Vacancy`. |
| **Ubiquitous Language** | Single language of the domain, used in code, events, API and documentation. |
| **Vacancy** | Public vacancy of the catalogue; aggregate inside `Employer`. |
| **Vacancies Market** | The service in this repository; it owns the Vacancy Management context and the vacancy catalogue. |
