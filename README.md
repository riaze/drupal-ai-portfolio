# TenderPilot AI

[![CI](https://github.com/riaze/tenderpilot-ai/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/riaze/tenderpilot-ai/actions/workflows/ci.yml)

Drupal 11 application that imports French public IT tenders from BOAMP open
data and enriches them with Claude: a French summary, technologies, budget and
deadline extracted from free text, and a fit score against a profile.

Built as a portfolio project to show modern Drupal (custom modules, Queue API,
Search API, config management, CI) and responsible AI integration (structured
output, validation, caching, cost limits, no personal data).

> **Status:** Phase 2 (import). See [docs/spec.md](docs/spec.md) for the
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
  by the DILA, reused under the Licence Ouverte / Etalab 2.0, through its
  public API (no key, paged requests spaced 500 ms apart).
- Scope: notices of the last 90 days with the BOAMP IT descriptors
  (163 "Informatique (prestations de services)", 186 "Logiciel"), kept when a
  CPV code is in division 72 or when the notice has no CPV code (most MAPA
  notices).
- No personal data: the import reads a whitelist of fields (notice ID,
  title, buyer organisation, CPV, department, dates, estimated value,
  description, source URL) and nothing else. Contact blocks and award winners
  are never read, and emails and phone numbers written in titles or
  descriptions are replaced by `[coordonnée supprimée]`. Nothing personal is
  sent to the LLM. A person's name written inside free text cannot be
  detected reliably (accepted residual risk, spec R-04).
- Update requests from the DILA (published on the dataset's data.gouv.fr
  page): re-running the import updates every changed notice in place; a notice
  that must be removed is deleted by hand (`ddev drush entity:delete node
  <nid>`) and the request is noted in the spec decision log.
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

Import tenders (about 500 for 90 days, 20 seconds):

```bash
cd drupal
ddev drush tender:import --process           # fetch, queue and write now
ddev drush tender:import --dry-run --days=7  # counts only, writes nothing
```

Cron also fetches new notices once a day; the queue writes them.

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
