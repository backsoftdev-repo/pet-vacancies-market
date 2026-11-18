# Database Schema (ERD)

**Status:** accepted
**Date:** 2026-11-27
**Version:** 1.0

> **Related documentation:**
> [Bounded Context](./bounded-contexts/vacancies-market.md) |
> [Glossary](../glossary.md) |
> [Architecture Overview](../architecture-overview.md) |
> [ADR-011: Outbox](../adr/adr-011-outbox-pattern.md) |
> [README](../README.md)

The schema is PostgreSQL 16, created only by the migrations in
`database/migrations/`. Aggregate fields and business rules are canonical in the
[Bounded Context](./bounded-contexts/vacancies-market.md) §5; this file records
how those aggregates are stored and wired.

## 1. Diagram

Solid lines are foreign keys, the `}o--o{` pairs are many-to-many links through
the assignment tables.

```mermaid
erDiagram
    LOCATIONS {
        int id PK
        varchar name
        varchar iso_name
        int parent_id FK
        varchar type
    }

    EMPLOYERS {
        uuid id PK
        varchar title
        text description
        jsonb contacts
        varchar logo_url
        jsonb location_ids
        int version
    }

    INTERVIEWERS {
        uuid id PK
        uuid employer_id FK
        varchar full_name
        varchar position
        jsonb contacts
        varchar avatar_url
        bool is_active
        int version
        timestamp deleted_at
    }

    VACANCIES {
        uuid id PK
        uuid employer_id FK
        varchar title
        int min_salary
        int max_salary
        varchar status
        jsonb employment_types
        jsonb workplaces
        jsonb researcher_location_ids
        timestamp closed_at
        int version
    }

    SOURCES {
        uuid id PK
        uuid vacancy_id FK
        uuid portal_id FK
        varchar external_vacancy_id
        varchar external_url
        varchar title
        timestamp posted_at
    }

    CONTENTS {
        uuid id PK
        uuid source_id FK
        varchar type
        text value
    }

    JOBS {
        uuid id PK
        varchar title
        varchar category
        varchar sub_category
        uuid parent_job_id FK
        text description
        int version
        timestamp deleted_at
    }

    REQUIREMENTS {
        uuid id PK
        varchar title
        text description
        varchar category
    }

    PORTALS {
        uuid id PK
        varchar code
        varchar name
        varchar base_url
    }

    VACANCY_JOB_ASSIGNMENTS {
        uuid vacancy_id PK
        uuid job_id PK
    }

    VACANCY_REQUIREMENT_ASSIGNMENTS {
        uuid vacancy_id PK
        uuid requirement_id PK
    }

    JOB_REQUIREMENTS {
        uuid job_id PK
        uuid requirement_id PK
    }

    OUTBOX_MESSAGES {
        bigint id PK
        uuid event_id
        varchar event_type
        jsonb payload
        timestamp published_at
        int retry_count
        text last_error
    }

    LOCATIONS ||--o{ LOCATIONS : "parent of"
    EMPLOYERS ||--o{ VACANCIES : owns
    EMPLOYERS ||--o{ INTERVIEWERS : employs
    VACANCIES ||--o{ SOURCES : "imported from"
    SOURCES ||--o{ CONTENTS : has
    PORTALS ||--o{ SOURCES : "source of"
    JOBS ||--o{ JOBS : "parent job"
    VACANCIES ||--o{ VACANCY_JOB_ASSIGNMENTS : ""
    JOBS ||--o{ VACANCY_JOB_ASSIGNMENTS : ""
    VACANCIES ||--o{ VACANCY_REQUIREMENT_ASSIGNMENTS : ""
    REQUIREMENTS ||--o{ VACANCY_REQUIREMENT_ASSIGNMENTS : ""
    JOBS ||--o{ JOB_REQUIREMENTS : ""
    REQUIREMENTS ||--o{ JOB_REQUIREMENTS : ""
```

## 2. Tables and their aggregates

| Table | Owner | Notes |
| --- | --- | --- |
| `employers` | `Employer` (root) | `location_ids` is a JSONB array of `locations.id` |
| `vacancies` | `Vacancy` (inside `Employer`) | `employment_types`, `workplaces`, `researcher_location_ids` are JSONB arrays |
| `sources` | `Source` (inside `Vacancy`) | `UNIQUE(vacancy_id, external_url)` — one source per URL |
| `contents` | `Content` (inside `Source`) | one row per content block |
| `interviewers` | `Interviewer` (inside `Employer`) | soft delete through `deleted_at` |
| `jobs` | `Job` (reference entity) | soft delete, self-reference on `parent_job_id` |
| `requirements` | `Requirement` (reference entity) | `title` is unique, case-insensitive |
| `locations` | `Location` (reference entity) | int ids, self-reference for the tree |
| `portals` | external (`Portal` of the parsing service) | the catalogue stores only `portal_id` |
| `vacancy_job_assignments` | — | many-to-many `Vacancy ↔ Job` |
| `vacancy_requirement_assignments` | — | many-to-many `Vacancy ↔ Requirement` |
| `job_requirements` | — | many-to-many `Job ↔ Requirement` |
| `outbox_messages` | — | transactional outbox, see ADR-011 |

## 3. Design notes

- **Reference data is relational, aggregate data is partly JSONB.** `Job`,
  `Requirement` and `Location` rows are dictionaries referenced by id; the
  lists inside `Vacancy` and `Employer` are JSONB arrays because they are
  always read with their owner and never queried on their own.
- **Uniqueness is enforced where it is a business rule:** one source per
  external URL, one requirement title, one portal code.
- **Soft delete** (`deleted_at`) on `jobs` and `interviewers` keeps history for
  catalogue changes; hard delete is never issued by the service.
- **Integrity:** foreign keys are declared for aggregate links, not for
  reference ids inside JSONB columns — those are validated in the domain
  (`Location` ids, `Portal` ids).
- **Outbox:** `event_id` is unique, `published_at` is indexed; the publisher
  polls unpublished rows (ADR-011).
