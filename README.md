# TenderPilot AI

[![CI](https://github.com/riaze/tenderpilot-ai/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/riaze/tenderpilot-ai/actions/workflows/ci.yml)

Drupal 11 application that imports French public IT tenders from BOAMP open
data and enriches them with Claude: a French summary, technologies, budget and
deadline extracted from free text, and a fit score against a profile.

Built as a portfolio project to show modern Drupal (custom modules, Queue API,
Search API, config management, CI) and responsible AI integration (structured
output, validation, caching, cost limits, no personal data).

> **Status:** Phase 0 (environment). See [docs/spec.md](docs/spec.md) for the
> v1 scope, phases and approval gates.

## Architecture

```mermaid
flowchart LR
  boamp[(BOAMP open data<br>Licence Ouverte)] --> imp[tender_import<br>Queue API, field whitelist]
  imp --> nodes[Tender nodes<br>no personal data]
  nodes --> ai[tender_ai<br>Drupal AI + Claude<br>JSON schema, cache, cost guard]
  ai --> nodes
  nodes --> search[Search API + Facets]
  search --> ui[tenderpilot theme<br>AI labels, legal pages]
```

Details: [docs/architecture.md](docs/architecture.md). Decisions:
[ADR 0001](docs/adr/0001-drupal-core-over-a-distribution.md),
[ADR 0003](docs/adr/0003-no-analytics-and-no-cookie-banner.md).

## Where AI is used, and where it is not

| Task | Plain PHP | Claude |
| --- | --- | --- |
| Import, filter by CPV, department, deadline | Yes | No |
| Keyword search, facets, fit score | Yes | No |
| 80-word French summary of a long notice | No | Yes |
| Budget and deadline from free text when structured fields are missing | No | Yes |
| Indirect relevance ("portail web", "CMS open source" → Drupal-related) | No | Yes |

Every AI call is validated against a JSON schema, cached by content hash and
capped by daily and monthly limits. AI output is labelled in the UI.

## Data and legal

- Source: [BOAMP](https://www.data.gouv.fr/datasets/boamp) open data published
  by the DILA, reused under the Licence Ouverte / Etalab 2.0.
- No personal data: buyer contact names, emails and phone numbers are dropped
  at import and never sent to the LLM.
- AI summaries are not legal or procurement advice; each tender links to the
  original notice.

## Run it locally

Requirements: Docker, [DDEV](https://docs.ddev.com/) 1.25+, GNU Make.
Optional: `pre-commit` and `gitleaks`.

```bash
git clone git@github.com:riaze/tenderpilot-ai.git
cd tenderpilot-ai
make setup     # DDEV, Composer, install from config/sync
make hooks     # Git hooks: linters, gitleaks, Conventional Commits
```

The site runs at <https://tenderpilot.ddev.site> (French) and `/en` (English).

## Make targets

| Target | What it does |
| --- | --- |
| `make setup` | Start DDEV, install dependencies, install the site from `config/sync` |
| `make start` / `make stop` | Start or stop DDEV |
| `make lint` | `composer validate`, PHPCS (Drupal, DrupalPractice), PHPStan |
| `make test` | PHPUnit unit and kernel tests of custom code |
| `make export-config` | Export active configuration to `drupal/config/sync` |
| `make config-check` | Fail if active configuration differs from `drupal/config/sync` |
| `make secrets-scan` | gitleaks over the whole Git history |
| `make hooks` | Install the pre-commit and commit-msg hooks |

## Quality and CI

GitHub Actions on every pull request and push to `main`: `composer validate`,
`composer audit`, PHPCS, PHPStan, PHPUnit, a fresh install from
`config/sync` with a config drift check, and a gitleaks scan.

## Roadmap

v1 (1 week): import, AI enrichment, fit score, search, legal pages, demo.
Later: RAG assistant over tenders, AI agent, matching, public sandbox
([docs/roadmap-tenderpilot.md](docs/roadmap-tenderpilot.md)).
