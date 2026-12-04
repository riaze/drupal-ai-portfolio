# Phase 1: Data model (Day 1-2)

Goal: the Tender content type, its taxonomies and the base modules, all in
config/sync, reproducible on a fresh install. No import code, no AI calls yet.

Spec references: docs/spec.md sections 5 (FR-03, FR-05, FR-16), 6 (LEG-02)
and 7 (data model).

## Work on a branch
`git switch -c phase-1-data-model` from an up-to-date `main`.

## Tasks

### 1. Base modules (moved from Phase 0)
```bash
cd drupal
ddev composer require drupal/ai drupal/ai_provider_anthropic drupal/search_api drupal/facets
ddev drush en ai ai_provider_anthropic search_api search_api_db facets -y
```
- Check every module supports Drupal 11.4 before requiring it. If one does
  not, stop and report; do not pin an old version silently.
- Do NOT configure an API key or a provider yet (Phase 3).
- Do not create a Search API index yet (Phase 5).

### 2. Taxonomies (French labels)
| Machine name | Label | Notes |
| --- | --- | --- |
| `cpv` | Code CPV | Term name = label, field `field_cpv_code` (string, e.g. `72000000`) |
| `department` | Département | Term name = label, field `field_department_code` (string, `77`, `2A`) |
| `notice_type` | Type d'avis | e.g. Avis de marché, Avis d'attribution, Rectificatif |

Not translatable. No terms in config (they are created by the import).

### 3. Content type `tender` (label "Appel d'offres")
Machine names are fixed; Phase 2 and 3 code depends on them.

| Field | Type | Card. | Required | Group |
| --- | --- | --- | --- | --- |
| title (base) | string | 1 | yes | BOAMP |
| `field_notice_id` | string (64) | 1 | yes | BOAMP: import key |
| `field_description` | text_long, format `plain_text` | 1 | no | BOAMP: chunkable for RAG |
| `field_buyer_org` | string (255) | 1 | no | BOAMP: organisation name only |
| `field_cpv` | entity reference → `cpv` | unlimited | no | BOAMP |
| `field_department` | entity reference → `department` | unlimited | no | BOAMP |
| `field_notice_type` | entity reference → `notice_type` | 1 | no | BOAMP |
| `field_publication_date` | datetime, date only | 1 | no | BOAMP |
| `field_deadline` | datetime, date and time | 1 | no | BOAMP |
| `field_estimated_value` | decimal (14,2), EUR | 1 | no | BOAMP |
| `field_source_url` | link, external only | 1 | yes | BOAMP |
| `field_content_hash` | string (64) | 1 | no | Computed |
| `field_ai_status` | list (string): `pending`, `done`, `failed` | 1 | yes, default `pending` | AI |
| `field_ai_summary` | text_long, format `plain_text` | 1 | no | AI |
| `field_ai_technologies` | string (64) | unlimited | no | AI |
| `field_ai_drupal_relevant` | boolean | 1 | no | AI |
| `field_ai_model` | string (128) | 1 | no | AI audit |
| `field_ai_run_at` | datetime | 1 | no | AI audit |
| `field_fit_score` | integer, 0 to 100 | 1 | no | Fit (Phase 4) |
| `field_fit_reason` | string (255) | 1 | no | Fit (Phase 4) |

Rules:
- **No field for a person** (contact name, email, phone, address of a person).
  This is LEG-02; the kernel test below enforces it.
- Not translatable; content language French.
- Not promoted to the front page; published by default; no revisions UI
  needed.
- Form display: computed and AI fields hidden (they are written by code).
- View display "default": BOAMP fields first, then the AI fields in a
  fieldset labelled "Analyse générée par IA" (real labelling comes in Phase 5).
- Pathauto pattern: `appels-offres/[node:title]`.
- Editor role: may view, not create or edit tenders (content comes from the
  import only).

### 4. Custom module `tender_core`
Path `drupal/web/modules/custom/tender_core`. Minimal, holds what config
cannot express:
- `tender_core.info.yml` (package TenderPilot, core_version_requirement ^11,
  depends on node, taxonomy, datetime, link, options, text).
- Unique constraint on `field_notice_id` for `tender` nodes, through
  `hook_entity_bundle_field_info_alter()` with core's `UniqueField`
  constraint (use a `#[Hook]` class in `src/Hook/`).
- `TenderFields` class with constants for every field machine name above,
  used by later modules instead of string literals.
- Enable it and add it to core.extension through `drush en` + config export.

### 5. Tests (`tender_core/tests/src/Kernel`)
- `TenderModelTest`: the bundle and every field in the table exist with the
  right type and cardinality; `field_ai_status` defaults to `pending`.
- `NoPersonalDataTest`: no field on `tender` has a name containing
  `contact`, `email`, `mail`, `phone`, `tel`, `person`, `nom_contact`
  (LEG-02 guard).
- `UniqueNoticeIdTest`: saving two tenders with the same `field_notice_id`
  fails validation.

### 6. Export and docs
- `make export-config`, then `make config-check` must be clean.
- Update docs/architecture.md "Overview" table: Tender content type → in place.

## Gate 1 acceptance
- [x] Fresh `make setup` installs the site with the Tender type and modules
- [x] Fields match the table above exactly (names, types, cardinality)
- [x] No personal-data field (NoPersonalDataTest passes)
- [x] `make lint`, `make test`, `make config-check` pass; CI green on the PR
- [x] Creating a Tender by hand in the admin works; a duplicate notice ID is
      refused

Gate 1 closed 2026-12-01 (merged as PR #4).
