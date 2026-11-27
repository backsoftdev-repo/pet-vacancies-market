# Agent workspace

This folder is part of the demo: it keeps the working agreement the AI coding
agent uses in this repository.

| File / folder | Purpose |
| --- | --- |
| [`DECISIONS.md`](./DECISIONS.md) | Settled decisions the agent applies instead of re-opening them |
| [`standards/`](./standards/) | Per-artifact rules (PHP, Laravel, Markdown, YAML, docs, tests, token economy) |
| `artifacts/` | Local scratch space for verification scripts; ignored by git |

The entry point the agent reads first is [`../AGENTS.md`](../AGENTS.md).
Architecture decisions that shape the service live in
[`../docs/adr/`](../docs/adr/README.md).
