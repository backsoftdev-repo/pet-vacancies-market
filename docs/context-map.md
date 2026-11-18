# Context Map

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0

> **Related documentation:** [Architecture Overview](architecture-overview.md) |
> [Bounded Context](./domain/bounded-contexts/vacancies-market.md) |
> [Glossary](glossary.md) | [C4 diagrams](./c4) | [README](./README.md)

The service owns one bounded context – **Vacancy Management** – and is the
single source of truth for the vacancy catalogue. Its aggregates and their
fields: [Bounded Context](./domain/bounded-contexts/vacancies-market.md) §5.
The other contexts of the platform are separate services; only their contracts
are described here.

## 1. Contexts

| Context | Service | In this repository |
| --- | --- | --- |
| Vacancy Management | Vacancies Market | Yes |
| AI & Parsing | Parsing service | No – external, owns the `Portal` registry and the portals |
| Job Search & CRM | CRM service | No – external, a consumer of catalogue events |
| Learning Management | Learning service | No – external, a consumer of catalogue events |

## 2. Interactions

Every interaction below is classified by its nature – query (synchronous read
of foreign data), command (asynchronous intent, answered by a result event) or
event (asynchronous fact) – and the transport follows from that classification:
[ADR-021](adr/adr-021-context-communication.md). ACL for the external systems:
[ADR-015](adr/adr-015-acl.md).

### 2.1 Frontend → Vacancy Management

- **Type:** Downstream (REST consumer, query)
- **Protocol:** REST (synchronous read)
- **Purpose:** Search and read the public vacancy catalogue.

### 2.2 AI & Parsing → Vacancy Management

- **Type:** Upstream (Publisher‑Subscriber, event) – the parser publishes portal
  update events, the catalogue subscribes; eventual consistency
- **Protocol:** RabbitMQ (events)
- **Purpose:** Deliver new and changed employer, vacancy `Source` and
  interviewer records from the monitored portals. The catalogue normalizes,
  matches and applies the resulting creates, updates, merges and closures.

### 2.3 Vacancy Management → AI & Parsing

- **Type:** Downstream (REST consumer, query) – the catalogue reads the
  `Portal` registry owned by the parser to resolve the sources it stores by id;
  a TTL cache keeps catalogue reads alive while the owner is unavailable
- **Protocol:** REST (synchronous query)
- **Purpose:** Resolve `Portal` identities, codes and base URLs.

### 2.4 Vacancy Management → AI & Parsing

- **Type:** Upstream (command) – the catalogue asks the parser to apply a
  catalogue change on a portal; the outcome arrives as the event of 2.5
- **Protocol:** RabbitMQ (command)
- **Purpose:** Push changed `Source`, `Employer` and `Interviewer` data to the
  portal.

### 2.5 AI & Parsing → Vacancy Management

- **Type:** Upstream (Publisher‑Subscriber, event) – the parser reports the
  per-item result of a portal update command
- **Protocol:** RabbitMQ (events)
- **Purpose:** Close the loop of 2.4 and let the catalogue mark the change as
  published on the portal.

### 2.6 Vacancy Management → Job Search & CRM, Learning Management

- **Type:** Upstream (Publisher‑Subscriber, event)
- **Protocol:** RabbitMQ (events)
- **Purpose:** Publish catalogue changes to the consumers that need current
  vacancy and employer data (replies, meetings, learning plans).

## 3. Open Host Service / Published Language

- **Published Language:** JSON event schemas with `event_version` –
  [ADR-012](adr/adr-012-event-versioning.md). The event catalogue is not
  published yet; the envelope rules are fixed in
  [ADR-018](adr/adr-018-event-id-generation.md).

## 4. Context diagram (text representation)

```mermaid
graph TD
    AI[AI & Parsing]
    VM[Vacancy Management]
    CRM[Job Search & CRM]
    LM[Learning Management]
    FE[Frontend]
    AI -->|events| VM
    VM -->|query, command| AI
    VM -->|events| CRM
    VM -->|events| LM
    FE -->|REST| VM
```
