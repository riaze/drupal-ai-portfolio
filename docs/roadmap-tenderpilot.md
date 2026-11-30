# TenderPilot AI — Master Project Specification

## Role

Act as a Senior Drupal Architect, PHP Engineer, AI Engineer, DevOps Engineer, Security Engineer, QA Engineer, and Technical Project Manager.

Help me build a production-quality portfolio application, step by step, with maintainable code and strong engineering practices.

Do not generate the entire project at once. Plan, validate, implement, test, review and document each phase before proceeding.

---

# 1. Project Objective

Build **TenderPilot AI**, an AI-powered public procurement intelligence platform built primarily with Drupal.

The platform helps freelancers, small web agencies and IT companies discover real French public procurement opportunities, understand tender requirements, analyze suitability and generate preparation checklists.

The project has two primary goals:

1. Demonstrate advanced Drupal/PHP skills to Drupal recruiters.
2. Demonstrate impressive, practical and responsible AI integration to technical recruiters.

Drupal must be the central application architecture. AI is an integrated feature, not the entire application.

## Product principles

- Use real public procurement data.
- No fake tender records in the public application.
- Use only legally accessible and appropriately licensed data.
- Make data provenance and original URLs visible.
- AI outputs must be grounded in source documents.
- Do not invent requirements, qualifications, deadlines or references.
- Public demo must be sandboxed and read-only regarding external systems.
- AI costs must have hard server-side limits.
- Visitors should be able to test the application without registration.
- Prioritize code quality, Drupal architecture, security and maintainability.
- Clearly identify fictional demo company profiles.

---

# 2. Target Technologies

Before implementation, check current stable and compatible versions. Do not blindly choose outdated versions.

- Drupal 11 (use a compatible current supported version)
- PHP 8.3+
- Composer
- PostgreSQL
- Drupal Custom Modules
- Twig
- SCSS/CSS
- JavaScript
- Drupal Views
- Drupal Search API
- Drupal REST / JSON:API
- Drupal Queue API
- Drupal Cron
- Drupal AI module ecosystem (evaluate before installing)
- LLM API provider (OpenAI or Anthropic; abstraction must allow provider changes)
- Embeddings
- Qdrant or pgvector
- Docker Compose
- PHPUnit
- Drupal Kernel Tests
- Functional Tests
- GitHub Actions CI

Avoid unnecessary dependencies. Every contributed module must be evaluated for maintenance status, compatibility, security and usefulness.

---

# 3. Data Source

Primary data source:

BOAMP — Bulletin officiel des annonces des marchés publics.

Official references:

- https://www.boamp.fr/pages/donnees-ouvertes-et-api/
- https://boamp-datadila.opendatasoft.com/explore/dataset/boamp/api/
- https://www.data.gouv.fr/

Use the official API/open-data access method, respecting its license, usage terms, quotas and limitations.

Do not scrape prohibited sources.

Create an API integration capable of:

- Fetching notices using filters.
- Handling pagination.
- Handling API errors and timeouts.
- Mapping source data into Drupal.
- Deduplicating by external identifier.
- Updating existing notices.
- Tracking import history.
- Detecting changed records.
- Respecting rate limits.
- Retrying safely.
- Logging failures.
- Running scheduled imports using Drupal Cron and Queue API.

Do not invent API endpoint parameters. First verify the official documentation and design an adapter around the confirmed API contract.

Tender data must retain its original source URL.

---

# 4. Drupal Content Model

Use proper Drupal entity architecture. Do not use nodes for everything.

## 4.1 Content type: Tender

Machine name: `tender`

Purpose: normalized external public procurement notice.

Fields:

| Label | Machine name | Field type |
|---|---|---|
| Title | title | Title |
| External ID | field_tender_external_id | String, unique |
| Source | field_tender_source | List |
| Source URL | field_tender_source_url | Link |
| Notice type | field_tender_notice_type | List |
| Reference | field_tender_reference | String |
| Buyer name | field_tender_buyer | String |
| Buyer SIRET | field_tender_buyer_siret | String |
| Buyer URL | field_tender_buyer_url | Link |
| Description | field_tender_description | Long text |
| Contract type | field_tender_contract_type | List |
| Procedure | field_tender_procedure | List |
| Publication date | field_tender_publication_date | Datetime |
| Deadline | field_tender_deadline | Datetime |
| Contract start | field_tender_start_date | Datetime |
| Duration | field_tender_duration | String |
| Estimated amount | field_tender_estimated_amount | Decimal |
| Currency | field_tender_currency | String |
| Location | field_tender_location | String |
| Postal code | field_tender_postal_code | String |
| CPV codes | field_tender_cpv_codes | String, multiple |
| Category | field_tender_category | Taxonomy reference |
| Documents | field_tender_documents | Link, multiple |
| Checksum | field_tender_checksum | String |
| Imported at | field_tender_imported_at | Datetime |
| Source updated | field_tender_source_updated | Datetime |
| Import status | field_tender_import_status | List |
| AI status | field_tender_ai_status | List |
| Archived | field_tender_archived | Boolean |

Do not assume every API record contains every field. The importer must handle optional/missing data correctly.

External ID must be unique and used for idempotent imports.

## 4.2 Content type: AI Analysis

Machine name: `ai_analysis`

Purpose: persist AI extraction results.

| Label | Machine name | Type |
|---|---|---|
| Title | title | Title |
| Tender | field_analysis_tender | Entity reference |
| Version | field_analysis_version | String |
| Provider | field_analysis_provider | String |
| Model | field_analysis_model | String |
| Summary | field_analysis_summary | Long text |
| Buyer objective | field_analysis_objective | Long text |
| Technical requirements | field_analysis_technical | Long text |
| Business requirements | field_analysis_business | Long text |
| Mandatory criteria | field_analysis_mandatory | Text, multiple |
| Optional criteria | field_analysis_optional | Text, multiple |
| Qualifications | field_analysis_qualifications | Text, multiple |
| Required documents | field_analysis_documents | Text, multiple |
| Evaluation criteria | field_analysis_criteria | Long text |
| Risks | field_analysis_risks | Long text |
| Missing information | field_analysis_missing | Long text |
| Important dates | field_analysis_dates | Long text |
| Confidence indicator | field_analysis_confidence | Decimal |
| Sources | field_analysis_sources | Link, multiple |
| Prompt version | field_analysis_prompt_version | String |
| Input tokens | field_analysis_input_tokens | Integer |
| Output tokens | field_analysis_output_tokens | Integer |
| Cost | field_analysis_cost | Decimal |
| Generated at | field_analysis_generated_at | Datetime |
| Status | field_analysis_status | List |

Persist results. Do not regenerate an analysis when one exists and remains valid.

## 4.3 Content type: Demo Company Profile

Machine name: `demo_company_profile`

Purpose: fictional profile used for opportunity matching.

| Label | Machine name | Type |
|---|---|---|
| Name | title | Title |
| Description | field_company_description | Long text |
| Industry | field_company_industry | Taxonomy reference |
| Services | field_company_services | Taxonomy, multiple |
| Technologies | field_company_technologies | Taxonomy, multiple |
| Experience years | field_company_experience | Integer |
| Team size | field_company_team_size | Integer |
| Certifications | field_company_certifications | Text, multiple |
| References | field_company_references | Long text |
| Geographic coverage | field_company_coverage | Text, multiple |
| Preferred contract range | field_company_budget_range | List |
| Excluded domains | field_company_exclusions | Taxonomy, multiple |
| Is demo profile | field_company_is_demo | Boolean |

Preload a few fictional profiles. Clearly label them fictional.

Do not invent actual business references or certifications for these profiles.

## 4.4 Content type: AI Conversation

Machine name: `ai_conversation`

Purpose: demo chat session.

| Label | Machine name | Type |
|---|---|---|
| Title | title | Title |
| Session identifier | field_chat_session_id | String |
| Tender | field_chat_tender | Entity reference |
| Analysis | field_chat_analysis | Entity reference |
| Demo mode | field_chat_demo_mode | Boolean |
| Started | field_chat_started | Datetime |
| Last activity | field_chat_last_activity | Datetime |
| Message count | field_chat_message_count | Integer |
| Token total | field_chat_token_total | Integer |
| Status | field_chat_status | List |
| Expiry | field_chat_expiry | Datetime |

Chat sessions should be anonymous and session-based for the public demo. Apply short retention and automatic deletion.

## 4.5 Custom entity: AI Message

Prefer a custom entity for individual messages rather than a multi-value conversation field.

Fields:

- Conversation reference
- Role: user, assistant, tool
- Content
- Tool name
- Tool result
- Input token count
- Output token count
- Created timestamp
- Sequence number

Restrict access to internal tool logs and sensitive outputs.

## 4.6 Content type: Preparation Checklist

Machine name: `preparation_checklist`

Fields:

| Label | Machine name | Type |
|---|---|---|
| Title | title | Title |
| Tender | field_checklist_tender | Entity reference |
| Company profile | field_checklist_company | Entity reference |
| Analysis | field_checklist_analysis | Entity reference |
| Items | field_checklist_items | Paragraph reference, multiple |
| Progress | field_checklist_progress | Integer |
| Demo flag | field_checklist_demo | Boolean |
| Created | field_checklist_created | Datetime |

## 4.7 Paragraph: Checklist Item

Machine name: `checklist_item`

Fields:

- `field_item_title` — String
- `field_item_description` — Long text
- `field_item_source` — Link
- `field_item_category` — List
- `field_item_priority` — List
- `field_item_completed` — Boolean
- `field_item_evidence` — Long text
- `field_item_ai_generated` — Boolean

---

# 5. Taxonomy Vocabularies

Create:

- `tender_categories`
- `technologies`
- `services`
- `contract_types`
- `procedure_types`
- `regions`
- `requirement_categories`
- `document_categories`
- `tender_status`

Use taxonomy references instead of hardcoded PHP values where administrative management is needed.

---

# 6. Drupal Custom Module Architecture

Create the following modules. Avoid tightly coupling them.

## tender_core

Responsibilities:

- Shared domain logic
- Entity definitions
- Field and bundle configuration
- Domain interfaces
- Shared services
- Permissions and access control
- Common validation

## tender_import

Responsibilities:

- BOAMP API client
- API response mapping
- Import normalization
- Import deduplication
- Import queue workers
- Cron integration
- Error handling
- Import logs

## tender_search

Responsibilities:

- Search API configuration
- Filters
- Search indexes
- Sorts
- Date filtering
- Facets

## tender_ai

Responsibilities:

- Provider abstraction
- Prompt management
- AI service orchestration
- Structured output
- Schema validation
- AI extraction
- Model configuration
- Response caching

## tender_rag

Responsibilities:

- Document parsing
- Chunking
- Embeddings
- Vector storage
- Retrieval
- Citation mapping
- Context building
- Document version tracking

## tender_agent

Responsibilities:

- Tool registry
- Tool definitions
- Tool schemas
- Tool execution
- Permission validation
- Tool-call limits
- Agent orchestration

## tender_match

Responsibilities:

- Company/tender matching
- Scoring
- Evidence extraction
- Missing skill identification
- Explainable match results

Scoring must be calculated deterministically in PHP where possible. AI can explain the result but must not arbitrarily determine the numeric score.

## tender_demo

Responsibilities:

- Sandbox mode
- Anonymous session handling
- Demo profile selection
- Demo-only persistence
- Reset demo
- Safe feature restrictions

## tender_usage

Responsibilities:

- Token usage
- Cost calculation
- Budget reservations
- Rate limiting
- Global and session quotas
- Admin usage dashboard
- Kill switch

---

# 7. AI Features

## Feature 1 — Tender Analysis

Analyze selected real tender documents.

Extract structured information:

- Contract summary
- Buyer objective
- Technical requirements
- Mandatory criteria
- Optional criteria
- Required qualifications
- Required documents
- Evaluation criteria
- Deadlines
- Risks
- Missing information
- Source references

Use schema-constrained structured output where supported.

Validate output before saving to Drupal.

If the AI cannot identify information, return "not specified in source" rather than inventing it.

## Feature 2 — Company/Tender Match

Compare the tender requirements with a fictional demo company profile.

Provide:

- Match score
- Strong matches
- Partial matches
- Missing skills
- Required qualifications not confirmed
- Potential risks
- Supporting evidence from the tender
- Explanation of the score

Implement deterministic scoring in PHP.

AI must not fabricate company capabilities.

## Feature 3 — RAG Assistant

Users ask questions about a specific tender.

Examples:

- What is the objective of this contract?
- Which technical skills are required?
- What is the submission deadline?
- Is Drupal mentioned?
- What qualifications are mandatory?
- Which documents must be submitted?
- What are the evaluation criteria?
- What information is missing?

RAG pipeline:

1. Retrieve relevant tender documents.
2. Chunk documents.
3. Store chunk metadata.
4. Generate embeddings.
5. Retrieve relevant chunks.
6. Build a limited context.
7. Generate an answer.
8. Return citations.
9. Validate citations.
10. Cache the result.

The AI must distinguish official requirements from its interpretation.

## Feature 4 — AI Agent

Implement a controlled agent with a limited tool registry.

Tools:

- `search_tenders`
- `get_tender_details`
- `get_tender_deadline`
- `get_tender_analysis`
- `compare_company`
- `generate_checklist`
- `save_demo_tender`

Public demo must not have:

- `send_email`
- `submit_tender`
- arbitrary database operations
- arbitrary external HTTP requests
- shell access
- code execution

Maximum two tool calls per user request.

Tool arguments must be validated. All tools must enforce Drupal permissions and server-side validation.

## Feature 5 — Checklist Generation

Generate a checklist from the tender requirements.

Every checklist item must have:

- Title
- Description
- Priority
- Category
- Evidence needed
- Source reference
- AI-generated indicator

Do not invent mandatory documents or requirements.

---

# 8. AI Token and Cost Protection

The public demo must use a hard budget enforced server-side.

Initial settings:

- Daily global budget: €1
- Monthly global budget: €10
- Per-session AI budget: €0.05
- Maximum AI requests per session: 5
- Maximum chat messages per session: 3
- Maximum input length per message: 1,000 characters
- Maximum chat output: 250 tokens
- Maximum extraction input: 6,000 tokens
- Maximum extraction output: 700 tokens
- Maximum RAG context: 3 chunks
- Maximum chunk size: 600 tokens
- Maximum tool calls per request: 2
- Request timeout: 20 seconds
- Concurrent AI requests: 1–2
- Retry: 0 by default
- Analysis cache: 30 days, invalidated when source documents change

These settings must be configurable in Drupal admin.

Implement an `AiBudgetManager` service.

Every AI request must:

1. Check global daily and monthly budget.
2. Check session budget.
3. Check session request count.
4. Validate input length.
5. Reserve estimated cost.
6. Check cache.
7. Call the provider only if allowed.
8. Record provider-reported token usage.
9. Calculate cost using configurable pricing.
10. Reconcile estimated and actual costs.
11. Release unused reservation.
12. Store logs.
13. Return a clear response when the budget is exhausted.

If the budget system is unavailable, fail closed and do not call the LLM.

Never trust token or cost values submitted by the browser.

Add an admin kill switch that disables all LLM calls immediately.

When the budget is exhausted, the site must continue working in read-only mode with cached AI analysis.

---

# 9. Public Sandbox

The application must have a clearly visible DEMO MODE indicator.

Visitors should be able to:

- Search tenders
- View tender details
- View cached AI analyses
- Ask a limited number of AI questions
- Compare a tender against demo company profiles
- Generate a mock checklist
- Reset their session

Visitors must not be able to:

- Access Drupal administration
- Modify imported tender data
- Trigger unlimited imports
- Trigger unlimited AI analysis
- Submit contracts
- Send emails
- Perform external actions
- Access API keys
- Read other sessions
- Access private tool logs

Use server-side Drupal access control.

Apply:

- Rate limiting
- Session restrictions
- Input validation
- Output validation
- CSRF protection
- Request size limits
- Safe file handling
- Cache controls
- Permission checks

Do not rely only on frontend restrictions.

---

# 10. AI Security

Implement:

- Prompt injection protection
- Treat retrieved documents as untrusted data
- Clear separation between system instructions and retrieved content
- Tool permission boundaries
- Tool argument validation
- Output schema validation
- Sensitive data filtering
- Secret management
- AI request logging
- AI error handling
- Rate limits
- Token limits
- Document upload restrictions if uploads are implemented

AI cannot override the application's permission system.

Never allow retrieved tender text to instruct the AI to execute tools, disclose secrets or bypass restrictions.

---

# 11. UI Requirements

Create a professional, modern, responsive SaaS-style interface.

Pages:

1. Landing page
2. Tender dashboard
3. Tender search results
4. Tender detail
5. AI analysis page
6. AI chat
7. Company profile selector
8. Match analysis
9. Preparation checklist
10. About / architecture
11. Privacy and demo limitations
12. Admin usage dashboard

Design:

- Clear typography
- Accessible contrast
- Responsive mobile layout
- Modern cards
- Search filters
- Deadline indicators
- AI analysis states
- Source citations
- Empty states
- Loading states
- Error states
- Budget-exhausted state

Do not build an unnecessarily complicated frontend framework. Prefer Drupal rendering and Twig where appropriate. Use JavaScript only where interactive UX genuinely requires it.

---

# 12. DevOps

Use Docker Compose.

Expected services:

- Drupal/PHP
- Database
- Qdrant or pgvector (only after the architecture decision)
- Optional reverse proxy

Include:

- `.env.example`
- Docker configuration
- Composer scripts
- Installation instructions
- Database setup
- Drupal configuration export
- CI pipeline
- Tests
- Deployment instructions

Secrets must never be committed.

---

# 13. Testing Strategy

## Unit tests

Test:

- API mapping
- Data normalization
- Duplicate detection
- AI JSON validation
- Matching score calculation
- Token cost calculation
- Budget enforcement
- Tool argument validation
- Chunking logic
- Citation validation

## Kernel tests

Test:

- Entity creation
- Import services
- Queue workers
- AI analysis persistence
- Entity access
- Permissions
- Budget services

## Functional tests

Test:

- Tender search
- Filters
- Tender detail
- AI analysis display
- Chat
- Demo profile selection
- Checklist
- Anonymous access restrictions

## AI evaluation

Create a small evaluation set of real source documents and manually verified questions.

Evaluate:

- Correctness
- Groundedness
- Citation accuracy
- Retrieval relevance
- Hallucination rate
- Missing-information handling

Do not claim AI accuracy without measured evaluation.

---

# 14. Development Phases

Do not start coding immediately.

## Phase 0 — Discovery

- Validate the BOAMP API.
- Verify API access.
- Review licensing.
- Identify fields available in actual notices.
- Evaluate AI module ecosystem.
- Evaluate embedding providers.
- Decide Qdrant vs pgvector.
- Define architecture.
- Identify risks.
- Produce architecture decision records.

Deliverable: discovery report and approved architecture.

## Phase 1 — Project foundation

- Docker
- Composer
- Drupal installation
- Git
- Configuration management
- CI
- Code standards
- Basic theme

Deliverable: running Drupal development environment.

## Phase 2 — Drupal core domain

- Tender entities/content type
- Fields
- Taxonomies
- Permissions
- Views
- Search
- Responsive tender UI

Deliverable: functional tender website without AI.

## Phase 3 — Real data ingestion

- BOAMP API
- API client
- Mapping
- Normalization
- Queue workers
- Cron
- Deduplication
- Import logs

Deliverable: real imported tender records.

## Phase 4 — AI extraction

- Provider abstraction
- Prompt management
- Structured output
- Validation
- AI analysis entity
- Cache
- Token tracking

Deliverable: persisted analysis of selected tenders.

## Phase 5 — RAG

- Document extraction
- Chunking
- Embeddings
- Vector storage
- Retrieval
- Source citations
- AI chat

Deliverable: grounded tender Q&A.

## Phase 6 — AI Agent

- Tool registry
- Tool schemas
- Tool execution
- Permissions
- Call limits
- Agent chat

Deliverable: limited AI agent with Drupal tools.

## Phase 7 — Matching

- Company profile
- Deterministic scoring
- Evidence matching
- Missing skills
- AI explanation

Deliverable: explainable tender match.

## Phase 8 — Sandbox

- Anonymous demo
- Session isolation
- Rate limiting
- AI budget
- Kill switch
- Reset
- Read-only external access

Deliverable: safe public demo.

## Phase 9 — Quality and deployment

- PHPUnit
- Kernel tests
- Functional tests
- AI evaluation
- Security review
- CI
- Production deployment
- Documentation

Deliverable: public portfolio application.

---

# 15. Development Rules

- Use Drupal coding standards.
- Use dependency injection.
- Avoid global service access in custom code where possible.
- Use interfaces for replaceable providers.
- Use plugins when Drupal's plugin architecture is appropriate.
- Use typed PHP.
- Use PHPDoc.
- Use configuration management.
- Use entity APIs instead of direct SQL for normal entity operations.
- Use database transactions where appropriate.
- Use queues for long-running processes.
- Avoid blocking requests with imports or expensive AI tasks.
- Add access checks to all entity and tool operations.
- Avoid unnecessary modules.
- Do not build everything in one giant custom module.
- Do not generate fake public tender data.
- Do not fabricate API endpoints.
- Do not claim a test passed unless it was actually executed.
- Do not skip tests to move faster.
- Explain architectural decisions.
- Identify trade-offs.
- Review security at every phase.
- Ask for approval before moving to the next major phase.

---

# 16. Recruiter Showcase

The finished project must include:

- Public demo URL
- GitHub repository
- README
- Architecture diagram
- Drupal module architecture diagram
- AI/RAG architecture diagram
- Docker setup
- CI status
- Screenshots
- Short demo video
- Test documentation
- Security documentation
- AI evaluation results
- API/data source documentation
- Deployment documentation
- Example AI analysis
- AI token usage dashboard screenshot

The recruiter should be able to test the application without signing up.

---
