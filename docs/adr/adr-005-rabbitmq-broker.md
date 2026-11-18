# ADR-005: Choosing RabbitMQ as the Message Broker

**Status:** accepted
**Date:** 2026-09-27

## Context

The services of the platform exchange asynchronous events: the parsing service
publishes portal records, the catalogue publishes catalogue changes for the CRM
and the learning service, and commands travel in the opposite direction. The
broker must guarantee delivery, support the PHP client of the catalogue and be
operable locally.

## Decision

RabbitMQ is the broker of the platform. Events are published to `topic` or
`direct` exchanges; queues use delivery confirmation, persistent messages and a
dead-letter configuration. Each publishing service writes events through its
outbox (ADR-011), so publication is retryable.

## Why this decision

- Sufficient throughput for the peak load of the read API with the write stream
  of the ingest.
- Runs in Docker Compose next to the service, which keeps the local environment
  reproducible.
- Dead-letter queues give an explicit place for messages that cannot be
  processed, and a metric to alert on.
- A mature PHP client (`php-amqplib`) and a first-class Laravel integration.
- Persistent messages survive a broker restart; mirrored queues cover a node
  failure.

## Alternatives

- **Apache Kafka** – higher throughput, but heavier to operate and overkill for
  the current event volume.
- **Redis Pub/Sub** – no persistence and no dead-letter, so a restart loses
  events.
- **Cloud queue (SQS and analogues)** – vendor lock-in and no local mode
  without an emulator.

## Consequences

- Queue depth and processing delay are monitored
  (`rabbitmq_queue_messages`, `outbox_messages_unpublished`).
- Messages that fail after the retry policy go to the dead-letter queue and
  raise an alert.
- The broker is part of the local environment: `docker-compose.yml`, service
  `rabbitmq`.
- Growing beyond the broker's limits means a migration to Kafka; the
  event-driven contracts stay the same.

## Related artifacts

- ADR-011 (outbox pattern).
- ADR-021 (queries, commands and events).
- `docs/context-map.md` §2 (which interaction uses the broker).
