# Architecture Overview: Vacancies Market

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

> **Related documentation:** [Glossary](glossary.md) |
> [Context Map](context-map.md) |
> [Technical Requirements](technical-requirements.md) |
> [Bounded Context](domain/bounded-contexts/vacancies-market.md) |
> [Database Schema](domain/erd.md) | [README](./README.md)

This document covers the technology stack of the service and the
cross-functional principles its code follows. Requirements, capacity and
operational targets: [Technical Requirements](technical-requirements.md).

## 1. Stack

| Layer | Choice |
| --- | --- |
| Language / framework | PHP 8.5, Laravel 13 |
| Database | PostgreSQL 16 |
| Cache | Redis 7 |
| Event broker | RabbitMQ 3.13 |
| Runtime | Docker Compose (service `app`, host port 8001) |
| Tests | PHPUnit 12 – unit, feature, integration suites |
| Static analysis | PHPStan, Psalm, PHPCS (PSR-12 + Slevomat) |
| Architecture check | Deptrac (layer dependency rules) |

Dependencies are managed by Composer; the service has no frontend build.

## 2. Cross-cutting principles

### 2.1 Clean Architecture

Layers: **Presentation → Application → Domain**, with **Infrastructure**
implementing the ports declared by the inner layers. The domain layer is
isolated from frameworks: aggregates are `final` classes with private
constructors, Eloquent models live only in Infrastructure and act as a table
gateway, mappers translate between the two. The dependency direction and the
per-layer folder layout are enforced by Deptrac.

How aggregates are created, restored and persisted without leaking Eloquent
into the domain: [ADR-017](./adr/adr-017-aggregate-creation-and-hydration.md).

### 2.2 Event-driven integration

The service publishes committed catalogue changes as domain events and
consumes the parsing service's records asynchronously: scalability, loose
coupling, fault tolerance. Synchronous REST is used for reads of foreign
reference data and for commands whose result the caller needs in the same
request – [ADR-021](./adr/adr-021-context-communication.md). Interactions per
neighbour – [Context Map](context-map.md) §2.

### 2.3 Event versioning

Each event carries `event_version`; a breaking change increases the version and
the old version is published in parallel for at least 30 days –
[ADR-012](./adr/adr-012-event-versioning.md). Generation and uniqueness of
`event_id` – [ADR-018](./adr/adr-018-event-id-generation.md).

### 2.4 Idempotency

Synchronous APIs accept `Idempotency-Key`; asynchronous consumers deduplicate
by `event_id` – [ADR-013](./adr/adr-013-idempotency.md).

### 2.5 Outbox

An event is written to `outbox_messages` in the same transaction as the
aggregate, and a separate publisher forwards it to RabbitMQ –
[ADR-011](./adr/adr-011-outbox-pattern.md). Current state: the table, its model
and the write path are in place; the publisher and the event catalogue are the
next implementation step.

## 3. Delivery and contracts

- **Local run:** `docker-compose.yml` (app, PostgreSQL, Redis, RabbitMQ),
  entry points in `Makefile` (`make init`, `make seed`, `make test*`).
- **Migrations:** expand-contract, no destructive change in the same release
  as the code that stops using the old schema –
  [ADR-008](./adr/adr-008-deployment-migrations.md).
- **Contracts:** the OpenAPI file in `docs/api/vacancies-market/` is the single
  source of truth for the read API; Markdown is linted by `make test-md` in CI
  (`.github/workflows/ci.yml`).
