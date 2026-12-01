# Architecture

TenderPilot AI is one Drupal 11 site (PHP 8.3, MariaDB, DDEV locally). Full
requirements: [spec.md](spec.md). Long-term vision: [roadmap-tenderpilot.md](roadmap-tenderpilot.md).

## Overview (v1)

```mermaid
flowchart LR
  boamp[(BOAMP open data)] --> imp[tender_import<br>Queue API, field whitelist]
  imp --> nodes[Tender nodes]
  nodes --> ai[tender_ai<br>AI module + Anthropic Provider]
  ai --> nodes
  nodes --> search[Search API + Facets]
  search --> ui[Views + tenderpilot theme]
```

| Part | Status |
| --- | --- |
| Drupal 11 baseline, FR/EN, `page` type, `tenderpilot` theme, CI | In place (Phase 0) |
| Tender content type, `cpv` / `department` / `notice_type` taxonomies, `tender_core` (unique notice ID, `TenderFields` names), base modules (AI, Anthropic Provider, Search API, Facets, Field Group) | In place (Phase 1) |
| `tender_import`: BOAMP client, per-format normalizer (eForms, FNSimple, MAPA, DIVERS), field whitelist and contact scrubbing, queue worker with retries, `tender:import` Drush command, daily cron, `tender_import_issue` table | In place (Phase 2) |
| `tender_ai` (Claude enrichment) | Phase 3 |
| Fit score, Search API UI | Phase 4-5 |

Sections below are carried over from the previous baseline and still apply.

## Multilingual

- French is the default language, without URL prefix; English is under `/en`.
  The language switcher names each language in its own language and sets
  `lang`/`hreflang`; translated pages carry `hreflang` alternates.
- Interface strings of custom code are translated in
  `translations/fr.po` of the theme and of each custom module (imported by
  locale on install and by `drush locale:update`).
- Configuration is French with English translations in
  `config/sync/language/en/`.

**Pitfall handled:** when English is not the default language, locale
regenerates the English overrides of module-shipped configuration from the
module's English source on every module install. Changing a translatable key
of shipped configuration (metatag defaults, for example) is therefore undone
in English. Such settings live in configuration that no module ships: the
meta description pattern is in per-bundle metatag defaults (`node__page`,
`node__article`, …).

## Configuration management

- `drupal/config/sync` is the source of truth and is committed. Change
  configuration locally, `make export-config`, commit.
- `make config-check` (and CI) fails when the active configuration differs
  from `config/sync`.
- devel is never exported (`config_exclude_modules` in `settings.php`).
- A fresh install is `drush site:install --existing-config` **followed by
  `drush deploy`**: after a French install from configuration, core deletes
  the English language when it had nothing to revert
  (`install_config_revert_install_changes()` in `core/includes/install.core.inc`
  sets `keep_english` only when it imports changes). The deploy re-imports
  English and its translations. `make setup` and CI both do this.

## Production environment contract

What any hosting target must provide. Nothing below is stored in Git.

### Environment variables

| Variable | Required | Purpose |
| --- | --- | --- |
| `DRUPAL_DB_NAME`, `DRUPAL_DB_USER`, `DRUPAL_DB_PASSWORD`, `DRUPAL_DB_HOST` | yes | Database connection (`DRUPAL_DB_PORT` defaults to 3306, `DRUPAL_DB_DRIVER` to `mysql`) |
| `DRUPAL_HASH_SALT` | yes | Random secret, for example `openssl rand -base64 55` |
| `DRUPAL_TRUSTED_HOSTS` | yes | Comma-separated host regexes, e.g. `^example\.fr$,^www\.example\.fr$` |
| `DRUPAL_SITE_MAIL` | yes | Sender address of site emails |
| `DRUPAL_CONTACT_RECIPIENT` | yes | Address receiving contact form messages |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD` | yes | SMTP relay; `SMTP_SCHEME` is `smtp` (STARTTLS, default) or `smtps` |
| `DRUPAL_BASE_URL` | yes | Public base URL used in the XML sitemap, e.g. `https://example.fr` |
| `DRUPAL_PRIVATE_PATH` | no | Private files directory (default `../private`) |
| `DRUPAL_REVERSE_PROXY_ADDRESSES` | no | Proxy IPs, when behind a load balancer or CDN |

### Platform

- PHP 8.3 or later with `gd` built with WebP support, `pdo_mysql`, `mbstring`,
  `xml`, `zlib` and OPcache; `memory_limit` of at least 256M.
- MariaDB 10.6+ or MySQL 8.0+ (MariaDB 11.8 locally and in CI).
- Web server pointing to `drupal/web`, HTTPS only.
- Writable: `drupal/web/sites/default/files` and the private directory.
- Cron: `automated_cron` runs every 3 hours from visitor requests; a system
  cron calling `vendor/bin/drush cron` hourly is preferable in production
  (then uninstall `automated_cron`).

### Deployment

```bash
cd drupal
composer install --no-dev --optimize-autoloader
vendor/bin/drush deploy -y                     # updates, config import, cache rebuild
```

First deployment: `vendor/bin/drush site:install --existing-config -y`,
then the two commands above.

## Security notes

- Secrets only in environment variables; gitleaks in the pre-commit hook and
  in CI over the full history. See [SECURITY.md](../SECURITY.md).
- Editors use `basic_html` only; no full HTML format for editors.
- BOAMP notice text and AI output are untrusted: rendered escaped, never executed or followed as instructions.
- JSON:API is read-only; personal contact forms and self-registration are
  disabled.
- Backlog: Content-Security-Policy and other security headers at the web
  server or with a module, restricting JSON:API resources.
