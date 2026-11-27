# C4 Diagrams

**Status:** accepted
**Date:** 2026-11-27
**Version:** 2.1

> **Related documentation:** [Glossary](../glossary.md) |
> [Architecture Overview](../architecture-overview.md) |
> [Context Map](../context-map.md) |
> [Bounded Context](../domain/bounded-contexts/vacancies-market.md) |
> [README](../README.md)

PlantUML sources using C4-PlantUML, rendered to SVG and PNG. The repository
covers the service it owns: level 3 (components). The system context and the
container views of the platform belong to the platform repositories.

| Level | Source | Rendered |
| --- | --- | --- |
| 3. Components | [components-vacancies-market.puml](./components-vacancies-market.puml) | [SVG](./components-vacancies-market.svg) / [PNG](./components-vacancies-market.png) |

![Component diagram of the service](./components-vacancies-market.svg)

## Regenerating

The include is pinned to a release tag of C4-PlantUML, so the picture stays
reproducible. Re-render both formats after editing the source:

```bash
docker run --rm -v "$PWD":/c plantuml/plantuml:1.2024.8 \
  -tsvg /c/components-vacancies-market.puml
docker run --rm -v "$PWD":/c plantuml/plantuml:1.2024.8 \
  -tpng /c/components-vacancies-market.puml
```

Responsibilities and aggregates – the
[Bounded Context](../domain/bounded-contexts/vacancies-market.md) file §5;
stack – [Architecture Overview](../architecture-overview.md) §1; integrations –
[Context Map](../context-map.md).
