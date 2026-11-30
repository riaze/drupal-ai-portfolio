# Phase 0: Environment (Day 1)

Goal: a clean, renamed Drupal 11 baseline that installs from config, with
nothing left from the old portfolio site.

## Done by the PM on 2026-11-30 (branch `drupal-showcase`)
- [x] Inventory and keep / delete table (docs/spec.md, section 8), approved
- [x] Portfolio content, modules, content types, workflow, Python service,
      infra and reports deleted
- [x] Renamed to TenderPilot: DDEV project `tenderpilot`, composer package
      `riaze/tenderpilot-ai`, theme `tenderpilot`, site name
- [x] Theme no longer depends on the deleted `portfolio_content` module
- [x] CI and Makefile: content import steps removed
- [x] CLAUDE.md, docs/spec.md, README rewritten

## To do by the developer (needs DDEV and PHP on the Mac)
1. `cd drupal && ddev stop --unlist drupal-ai-portfolio` (old project name)
2. `ddev composer remove league/commonmark` (used only by the deleted
   Markdown importer; this also refreshes composer.lock for the new name)
3. From the repo root: `make setup` (fresh install from config/sync)
4. `make lint && make test && make config-check`
5. Install the Phase 0 modules, then `make export-config`:
   `ddev composer require drupal/ai drupal/ai_provider_anthropic drupal/search_api drupal/facets`
   `ddev drush en ai ai_provider_anthropic search_api search_api_db facets -y`
   (Key and Admin Toolbar are already installed. Do not add an API key yet.)
6. Push the branch and open a PR; CI must be green.

## Gate 0 acceptance
- [ ] Fresh clone + `make setup` works in under 15 minutes
- [ ] `ddev drush status` healthy, front page and /en load with the
      tenderpilot theme
- [ ] `make lint`, `make test`, `make config-check` pass; CI green on the PR
- [ ] No secret in the repo (`make secrets-scan`)
- [ ] GitHub repo renamed `tenderpilot-ai` (Settings > General), then
      `git remote set-url origin https://github.com/riaze/tenderpilot-ai.git`
