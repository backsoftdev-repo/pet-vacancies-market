# Vacancies Market

[![CI](https://github.com/backsoftdev-repo/pet-vacancies-market/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/backsoftdev-repo/pet-vacancies-market/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

Read API of a vacancy catalogue – a Laravel service built with Clean
Architecture and domain-driven design.

The service is the catalogue of a job-search platform: it stores employers,
vacancies, interviewers, jobs, requirements and locations, and publishes
catalogue changes to the other services of the platform. New and changed
records arrive from a separate parsing service, which is out of scope here.

Documentation: [docs/](docs/README.md) · [documentation site](https://backsoftdev-repo.github.io/pet-vacancies-market/)

![Component diagram of the service](docs/c4/components-vacancies-market.svg)

## Stack

| Concern         | Choice                                    |
| --------------- | ----------------------------------------- |
| Language        | PHP 8.5                                   |
| Framework       | Laravel 13                                |
| Database        | PostgreSQL 16                             |
| Cache           | Redis 7                                   |
| Event broker    | RabbitMQ 3.13 (publisher planned)         |
| Runtime         | Docker Compose                            |
| Tests           | PHPUnit 12 – unit, feature, integration   |
| Static analysis | PHPStan, Psalm, PHPCS (PSR-12 + Slevomat) |
| Boundaries      | Deptrac – layer dependency rules          |

## Quick start

```bash
make init   # .env, images, containers, schema
make seed   # optional: a demo catalogue to browse and filter
```

The API answers on `http://localhost:8001/api/v1`.

```bash
curl -X QUERY http://localhost:8001/api/v1/vacancies \
  -H 'Content-Type: application/json' \
  -d '{"job_id":"<uuid>","page":1,"per_page":20}'
```

## API

| Method  | Path               | Purpose                       |
| ------- | ------------------ | ----------------------------- |
| `QUERY` | `/v1/vacancies`    | Search vacancies with filters |
| `GET`   | `/v1/vacancy/{id}` | One vacancy with requirements |
| `QUERY` | `/v1/jobs`         | Jobs by ids                   |
| `GET`   | `/v1/locations`    | Location vocabulary, nested   |
| `GET`   | `/v1/health`       | Liveness probe                |

The OpenAPI file in
[`docs/api/vacancies-market/`](docs/api/vacancies-market/openapi.yaml) is the
single source of truth for the contract.

## Architecture

- **Layers:** Presentation → Application → Domain; Infrastructure implements
  the ports of the inner layers and is the only place that knows Eloquent.
  The rules are enforced by Deptrac.
- **Aggregates:** `final` classes with a private constructor, `create()` for
  creation and `reconstitute()` for hydration – see
  [ADR-017](docs/adr/adr-017-aggregate-creation-and-hydration.md).
- **Events:** committed changes are written to `outbox_messages` in the same
  transaction as the aggregate – [ADR-011](docs/adr/adr-011-outbox-pattern.md);
  the publisher is the next step.
- **Contracts:** `QUERY` for search, `GET` for reads, paginated envelopes.

## AI-assisted engineering

The repository keeps the working agreement with the AI coding agent next to
the code:

- [`AGENTS.md`](AGENTS.md) – rules the agent reads before touching the service:
  layers, validation, local runtime, quality gates.
- [`.ai-agent/DECISIONS.md`](.ai-agent/DECISIONS.md) – settled decisions the
  agent must not re-open.
- `.ai-agent/standards/` – per-artifact standards (PHP, Laravel, Markdown,
  YAML, tests).
- `.ai-agent/artifacts/` – small verification scripts the agent used to check
  behaviour against the running stack.

Architecture decisions themselves are recorded as ADRs in
[docs/adr/](docs/adr/README.md).

Design docs start at [docs/README.md](docs/README.md).

## Quality gates

```bash
make db-test-prepare   # once: creates the test database
make test              # unit, feature and integration suites + static analysis
make test-unit
make test-feature
make test-integration
make test-phpstan
make test-psalm
make test-phpcs
make test-deptrac
make test-md           # markdownlint over the documentation
```

## Repository layout

```text
app/
  Presentation/   HTTP controllers, requests, resources, middleware
  Application/    use cases and handlers
  Domain/         entities, aggregates, value objects, repositories (ports)
  Infrastructure/ Eloquent models, mappers, repositories, providers
database/         migrations, factories, seeders
docs/             architecture, requirements, ADRs, OpenAPI
tests/            unit, feature and integration suites
deploy/           Dockerfile, entrypoint and nginx configuration
```

## License

MIT – see [LICENSE](LICENSE).
