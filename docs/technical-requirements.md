# Technical Requirements: Vacancies Market

**Status:** accepted
**Date:** 2026-11-26
**Version:** 2.0
**Target load:** 50,000 concurrent active users
**Application version:** v1.0

> **Related documentation:** [Glossary](glossary.md) |
> [Architecture Overview](architecture-overview.md) |
> [Context Map](context-map.md) | [README](./README.md)

## 1. Non-Functional Requirements (NFR)

### 1.1 Performance and scalability

- **Concurrent users:** 50,000 sessions; **average RPS** ~10,000, **peak** up
  to 20,000 (9:00–11:00 UTC+3, 2–3 hours). The read API takes the whole load;
  writes arrive asynchronously from the parsing service.
- **Autoscaling:** CPU 70% per replica; p99 latency above the SLO adds
  replicas.
- **Buffer:** minimum replicas cover the average load with a 30% buffer;
  resources per replica – §2.1.

### 1.2 Service Level Objectives – latency (p95 / p99)

Paths are relative to the API base URL.

| Operation                             | p95    | p99    | Note                                 |
| ------------------------------------- | ------ | ------ | ------------------------------------ |
| `QUERY /v1/vacancies`                 | 300 ms | 600 ms | filtered search; cache planned       |
| `GET /v1/vacancy/{id}`                | 150 ms | 300 ms | single aggregate read                |
| `QUERY /v1/jobs`, `GET /v1/locations` | 150 ms | 300 ms | cached vocabulary                    |

- **Alerting:** p99 above target by 50% for 5 minutes – warning, by 100% –
  critical; Prometheus histograms with buckets covering these thresholds.

### 1.3 Availability and reliability

| Component                          | SLA   |
| ---------------------------------- | ----- |
| Vacancies Market API               | 99.9% |
| RabbitMQ (event delivery)          | 99.9% |

- **RTO / RPO:** RTO 1 h, RPO 0 (synchronous PostgreSQL replication,
  auto-failover). RabbitMQ – RTO 1 h, RPO 0 (mirrored queues, persistent
  messages).
- **Error budget:** 2% per hour – warning, 5% per hour – critical.
- **Failure tolerance:** peak load with no more than 2 nodes of the service
  failing.
- **Geo-distribution:** single region; the service is stateless, so
  multi-region stays possible.

### 1.4 Consistency

- **With other services – eventual consistency:** p95 ≤ 2 s, p99 ≤ 5 s, alert at
  30 s (measured from event publication to visibility in the consumer).
- **Inside the service – strong consistency:** local transactions only; one
  aggregate per transaction.

## 2. Capacity Planning

### 2.1 Compute resources (production)

| Component            | CPU (cores) per replica | RAM (GB) | Min replicas          |
| -------------------- | ----------------------- | -------- | --------------------- |
| Vacancies Market     | 2                       | 2        | 6                     |
| PostgreSQL           | 4                       | 16       | 1 master + 2 replicas |
| Redis (cache)        | 2                       | 8        | 3 nodes (cluster)     |
| RabbitMQ             | 2                       | 4        | 3 nodes               |

*Demo environment: resources reduced 2–3 times.*

### 2.2 Data storage

| Database                    | Yearly growth     | Disk type | Min size |
| --------------------------- | ----------------- | --------- | -------- |
| PostgreSQL (catalogue)      | 50 GB             | SSD       | 200 GB   |
| RabbitMQ (persistent queues)| 50 GB             | SSD       | 100 GB   |
| Redis (cache)               | 20 GB (in-memory) | –         | RAM      |

## 3. Security

### 3.1 Authentication and authorization

- **Contract:** the read API declares a bearer token (`BearerAuth`) in
  OpenAPI. In the platform a gateway in front of the service validates it; the
  standalone demo serves the API open and stores no credentials.
- **Data:** the catalogue holds public data only – employers, vacancies,
  interviewers and their business contacts. Personal data of job seekers lives
  in the CRM context and never reaches this service.
- **Encryption:** AES-256 at rest, TLS 1.3 in transit; keys from environment
  variables (demo) or a secret manager (production).

## 4. API Requirements

- **Specification:** OpenAPI 3.2.1 in
  [`docs/api/vacancies-market/`](./api/vacancies-market/openapi.yaml); the spec
  is the single source of truth for the contract.
- **Versioning:** path prefix `/v1`.
- **Search:** criteria travel in the request body (`QUERY`), results are
  paginated with `page` / `per_page` and carry `current_page`, `per_page`,
  `total`, `last_page`.
- **Errors:** documented per operation – `401`, `404`, `422`, `429`; the error
  payload is declared in the spec, not in this document.
- **Rate limiting:** enforced by the platform gateway on the public read
  path; the contract documents the resulting `429` with a retry hint.
- **Correlation:** every request carries a request id. A valid `X-Request-Id`
  sent by the caller is kept, otherwise the service generates one; the value is
  returned in the `X-Request-Id` header and added to every log record of that
  request.
- **Response time:** every API response carries `X-Response-Time-Ms`.

## 5. Observability

The service already answers with a request id and a response time (§4). The
logs, metrics, traces and alerts below describe the target state of the
platform deployment; the service does not export metrics or traces yet.

### 5.1 Logging

- **Format:** structured JSON to stdout, collected by the platform log stack;
  `request_id` in every record of a request, `trace_id` once tracing is
  enabled.

### 5.2 Metrics and alerts (target)

**Metrics:** `http_requests_total`, `http_request_duration_seconds`,
`outbox_messages_unpublished`, `outbox_publish_failures_total`,
`catalogue_records_ingested_total{portal}`, `catalogue_ingest_errors_total`.

**Alerts:**

- p99 latency above the SLO of §1.2 (warning / critical by the thresholds
  above).
- `outbox_messages_unpublished` growing for 10 minutes (events are not
  reaching consumers).
- `catalogue_ingest_errors_total` > 20% for 5 minutes (portal payloads do not
  match the contract).
- A portal answering `403`/`429` or sending a ban signature (the parser reports
  it, the catalogue stops expecting its events).

## 6. Performance Testing Plan

- **Scenarios:** read-heavy (vacancy search – 90% of traffic), mixed with the
  asynchronous ingest of portal records.
- **Environment:** staging with production replica counts and a smaller
  database.
- **Goal:** 50,000 concurrent users at SLO latency; 30% overload degrades
  gracefully instead of crashing.
- **Automation:** nightly run at 10% of the target load, results in the
  monitoring stack.

## 7. Known Risks & Mitigations

| Risk                                        | Mitigation                                                                  |
| ------------------------------------------- | --------------------------------------------------------------------------- |
| External job portal outage                  | Serve cached catalogue data, alert, accept the staleness bound of §1.4.     |
| HTML or API structure change on a portal    | Configuration as code, contract validation of the ingested payloads.        |
| Event backlog between parser and catalogue  | Monitor outbox and queue depth; scale the consumer pool.                    |
| Upstream `Portal` registry unavailable      | TTL cache on the catalogue side, degrade to cached identities.              |
| Duplicate portal records after a retry      | Idempotent ingest keyed by `event_id` and by (`portal_id`, `external_id`).  |
| Search latency at peak                      | Redis cache, read replicas, index tuned for the filter combinations.        |
