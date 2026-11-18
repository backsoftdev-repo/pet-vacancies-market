# ADR-008: Deployment and Migrations Strategy

**Status:** accepted
**Date:** 2026-09-27

## Context

The service is deployed without downtime while its schema keeps changing. A
migration must not lock a table that serves the read API, and a release must be
reversible.

## Decision

- **Feature flags:** a feature that needs several releases is hidden behind an
  environment flag; the code ships first, the flag turns it on.
- **Deployment:** a new container starts next to the old one and the router
  switches traffic when the health check passes; the previous container stays
  for instant rollback.
- **Database migrations:** the expand-contract principle, one migration per
  step:
  - expand – add the new column or table, nullable and backward compatible;
  - migrate – the code writes both structures during the transition;
  - contract – drop the old structure in a later release, after the code that
    read it is gone.
- **CI:** a migration that drops a table or a column without a preceding expand
  step fails the review, and the whole suite runs against the migrated schema.

## Why this decision

- Expand-contract keeps every release compatible with the previous one, so a
  rolling switch never hits a missing column.
- A forward-only migration stream leaves one source of truth for the schema;
  rollback of data is a restore, not a reverse migration.
- Feature flags decouple "the code is deployed" from "the feature is on", which
  is what makes rollback cheap.

## Alternatives

- **Destructive migration in the same release as the code** – rejected: it
  makes old and new containers incompatible for the duration of the switch.
- **Locking `ALTER TABLE` on a large table** – rejected: it blocks the read API
  for the duration of the rewrite.

## Consequences

- Schema changes are slower: two or three releases per change.
- `database/migrations/` is append-only; a released migration is never edited.
- The repository carries both structures for one release, so the code reads and
  writes two shapes during the transition.

## Related artifacts

- `.github/workflows/ci.yml` (the suite runs on a migrated schema).
- `docs/architecture-overview.md` §3 (delivery and contracts).
