# GarageMind — AI-Powered Automotive Workshop Platform

Full-stack app for car repair workshops. AI is the core intelligence (diagnosis, RAG on technical docs,
workshop agent with tools, predictive maintenance, report generation) — not a chatbot bolted on.

## Stack

- Laravel 13 + Inertia + React (TypeScript), starter kit with Fortify auth
- MySQL (XAMPP / MariaDB), database `garagemind`, user `root`, empty password
- Pest for tests, Laravel Boost, Wayfinder for typed routes
- Later TPs: Sanctum (API), Queues + Reverb, Ollama (local LLM), embeddings/RAG, MCP server, evals

## Commands

- Start: start MySQL in XAMPP, then `composer run dev` → http://127.0.0.1:8000
- Tests: `php artisan test`
- Build front: `npm run build` — Lint PHP: `composer lint`
- Fresh DB with demo data: `php artisan migrate:fresh --seed` (wipes all data)
- Demo accounts (password `password`, already verified): `admin@demo.tn` (admin), `mecanicien@demo.tn` (mechanic),
  `client@demo.tn` (customer — 2 vehicles, one work order `in_progress` with the demo mechanic, one `pending`)
- Faker locale is `fr_FR` (`APP_FAKER_LOCALE`); factories use realistic French automotive data
- Verify a user locally (no emails sent): `php artisan tinker` →
  `App\Models\User::latest()->first()->markEmailAsVerified();`
- Windows note: PHP is `C:\xampp\php\php.exe`; the `zip`, `intl`, `gd`, `sodium` extensions must be enabled in
  `C:\xampp\php\php.ini`.

## User roles

Stored in `users.role` (enum, default `customer`).

| Role       | Who              | Can do                                                                                    |
| ---------- | ---------------- | ----------------------------------------------------------------------------------------- |
| `admin`    | Workshop manager | Everything: manage users, parts inventory, technical documents, all work orders           |
| `mechanic` | Technician       | See/update work orders assigned to them, change status, write notes, use parts, read docs |
| `customer` | Vehicle owner    | Manage own vehicles, open a repair request (symptoms), follow status, read final report   |

## Data model

### Entities

**users** (Laravel default + additions)

| Column | Type                                  | Notes              |
| ------ | ------------------------------------- | ------------------ |
| role   | enum: `admin`, `mechanic`, `customer` | default `customer` |
| phone  | string, nullable                      |                    |

**vehicles** — a car owned by a customer

| Column        | Type                                                  | Notes                                      |
| ------------- | ----------------------------------------------------- | ------------------------------------------ |
| id            | bigint PK                                             |                                            |
| customer_id   | FK → users                                            | owner (role `customer`), cascade on delete |
| make          | string                                                | e.g. Peugeot                               |
| model         | string                                                | e.g. 208                                   |
| year          | unsigned smallint                                     |                                            |
| vin           | string(17), unique                                    | Vehicle Identification Number              |
| license_plate | string, unique                                        |                                            |
| mileage       | unsigned int                                          | current km                                 |
| fuel_type     | enum: `petrol`, `diesel`, `hybrid`, `electric`, `lpg` |                                            |
| notes         | text, nullable                                        |                                            |
| timestamps    |                                                       |                                            |

**work_orders** — a repair / maintenance job on a vehicle (the central entity)

| Column            | Type                                    | Notes                                                                     |
| ----------------- | --------------------------------------- | ------------------------------------------------------------------------- |
| id                | bigint PK                               |                                                                           |
| reference         | string, unique                          | e.g. `WO-2026-0001`                                                       |
| vehicle_id        | FK → vehicles                           | cascade on delete                                                         |
| mechanic_id       | FK → users, nullable                    | assigned mechanic (role `mechanic`), null on delete                       |
| title             | string                                  | short summary, e.g. "Engine misfire at idle"                              |
| symptoms          | text                                    | **long text** — problem described by the customer (AI diagnosis input)    |
| diagnostic_codes  | json, nullable                          | OBD-II codes, e.g. `["P0300","P0171"]`                                    |
| status            | enum (see below)                        | **AI changes it in TP6**, default `pending`                               |
| priority          | enum: `low`, `normal`, `high`, `urgent` | default `normal`                                                          |
| mileage_at_intake | unsigned int                            | km when the car came in (predictive maintenance)                          |
| scheduled_at      | datetime, nullable                      | appointment                                                               |
| completed_at      | datetime, nullable                      |                                                                           |
| mechanic_notes    | text, nullable                          | raw notes written by the mechanic                                         |
| report            | longText, nullable                      | **long text** — structured / customer-friendly report (AI-generated, RAG) |
| estimated_cost    | decimal(10,2), nullable                 |                                                                           |
| final_cost        | decimal(10,2), nullable                 |                                                                           |
| timestamps        |                                         |                                                                           |

Work order `status` values (workflow):
`pending` → `diagnosing` → `awaiting_approval` → `in_progress` ⇄ `waiting_parts` → `completed`
(`cancelled` possible from any non-completed state).

**parts** — spare-parts inventory

| Column            | Type                                                                                                | Notes                               |
| ----------------- | --------------------------------------------------------------------------------------------------- | ----------------------------------- |
| id                | bigint PK                                                                                           |                                     |
| name              | string                                                                                              | e.g. "Front brake pads"             |
| sku               | string, unique                                                                                      | part reference                      |
| brand             | string                                                                                              |                                     |
| category          | enum: `engine`, `brakes`, `suspension`, `electrical`, `filters`, `fluids`, `tires`, `body`, `other` |                                     |
| description       | text, nullable                                                                                      |                                     |
| quantity_in_stock | unsigned int                                                                                        |                                     |
| min_stock         | unsigned int                                                                                        | reorder threshold (low-stock alert) |
| unit_price        | decimal(10,2)                                                                                       |                                     |
| timestamps        |                                                                                                     |                                     |

**part_work_order** — pivot: parts used in a work order

| Column        | Type             | Notes                           |
| ------------- | ---------------- | ------------------------------- |
| id            | bigint PK        |                                 |
| work_order_id | FK → work_orders | cascade on delete               |
| part_id       | FK → parts       | restrict on delete              |
| quantity      | unsigned int     |                                 |
| unit_price    | decimal(10,2)    | price at the time of use        |
| timestamps    |                  | unique (work_order_id, part_id) |

**technical_documents** — automotive knowledge base (RAG source in TP7)

| Column              | Type                                                                           | Notes                                                    |
| ------------------- | ------------------------------------------------------------------------------ | -------------------------------------------------------- |
| id                  | bigint PK                                                                      |                                                          |
| uploaded_by         | FK → users                                                                     | admin or mechanic, null on delete (nullable)             |
| title               | string                                                                         |                                                          |
| category            | enum: `manual`, `service_bulletin`, `procedure`, `dtc_guide`, `wiring_diagram` |                                                          |
| make                | string, nullable                                                               | null = applies to all makes                              |
| model               | string, nullable                                                               |                                                          |
| year_from / year_to | unsigned smallint, nullable                                                    | applicability range                                      |
| content             | longText                                                                       | **long text** — document body, chunked + embedded in TP7 |
| timestamps          |                                                                                |                                                          |

### Relationships

| Relation                                                    | Type | Foreign key                       |
| ----------------------------------------------------------- | ---- | --------------------------------- |
| User (customer) has many Vehicles                           | 1–N  | `vehicles.customer_id`            |
| Vehicle has many WorkOrders                                 | 1–N  | `work_orders.vehicle_id`          |
| User (mechanic) has many assigned WorkOrders                | 1–N  | `work_orders.mechanic_id`         |
| WorkOrder belongs to many Parts (with quantity, unit_price) | N–N  | pivot `part_work_order`           |
| User has many uploaded TechnicalDocuments                   | 1–N  | `technical_documents.uploaded_by` |

```mermaid
erDiagram
    USERS ||--o{ VEHICLES : "owns (customer_id)"
    USERS ||--o{ WORK_ORDERS : "assigned to (mechanic_id)"
    USERS ||--o{ TECHNICAL_DOCUMENTS : "uploads (uploaded_by)"
    VEHICLES ||--o{ WORK_ORDERS : "has (vehicle_id)"
    WORK_ORDERS ||--o{ PART_WORK_ORDER : uses
    PARTS ||--o{ PART_WORK_ORDER : "used in"

    USERS { bigint id string name string email enum role string phone }
    VEHICLES { bigint id bigint customer_id string make string model smallint year string vin string license_plate int mileage enum fuel_type }
    WORK_ORDERS { bigint id string reference bigint vehicle_id bigint mechanic_id string title text symptoms json diagnostic_codes enum status enum priority longtext report }
    PARTS { bigint id string name string sku enum category int quantity_in_stock int min_stock decimal unit_price }
    PART_WORK_ORDER { bigint work_order_id bigint part_id int quantity decimal unit_price }
    TECHNICAL_DOCUMENTS { bigint id bigint uploaded_by string title enum category string make string model longtext content }
```

### How the AI plugs into this model (later TPs)

- **Diagnosis (TP4–5):** reads `work_orders.symptoms` + `diagnostic_codes` + vehicle (make/model/year/mileage)
  → structured output: probable causes with confidence; mechanic validates.
- **Report generator (TP4–5):** turns `mechanic_notes` + parts used into `work_orders.report`.
- **Tool calling (TP6):** agent tools such as `checkPartStock`, `getVehicleHistory`, `findAvailableSlot`,
  `createWorkOrder`, `updateWorkOrderStatus` (changes `status`).
- **RAG (TP7):** `technical_documents.content` (and past `work_orders.report`) chunked + embedded.
- **Predictive maintenance:** vehicle `mileage` vs. history of completed work orders (`mileage_at_intake`,
  `completed_at`) → alerts for vehicles needing service.

## Web pages & REST API

- Web (Inertia): `GET /work-orders` → `WorkOrderController@index` → `resources/js/pages/work-orders/index.tsx`.
  Shared TS types in `resources/js/types/models.ts`.
- API (Sanctum token, `Authorization: Bearer <token>`, `Accept: application/json`): `routes/api.php`
    - `GET /api/user`
    - `apiResource('work-orders')` → `Api\WorkOrderController`, route names prefixed `api.` (avoid clashing with web names)
    - Output shaped by `WorkOrderResource`; input validated by `StoreWorkOrderRequest` (used for store + update)
- Customers only see work orders on their own vehicles (web + API index). Full authorization → Policies later.
- `work_orders.reference` is auto-generated (`WO-YYYY-#####`) on create if not provided.

## Background jobs & real time (TP3)

- `composer run dev` runs 4 processes: server, queue (`queue:listen`, `QUEUE_CONNECTION=database`), vite,
  reverb (port 8080). The `--debug` override was removed in TP4 to keep the terminal readable.
- AI diagnosis flow: "Diagnostic IA" button (staff only) on `/work-orders` → `POST /work-orders/{workOrder}/analyze`
  (or API `POST /api/work-orders/{id}/analyze` → **202**) → `WorkOrder::queueAnalysis()` sets
  `analysis_status=queued` and dispatches `App\Jobs\AnalyzeWorkOrder`.
- `AnalyzeWorkOrder`: sets `processing` → LLM diagnosis (see TP4 below) → `done` with `ai_confidence` +
  `ai_diagnosis`; `failed()` sets `failed` only (the last successful diagnosis stays visible, labelled as such).
  Symptoms under 5 words throw (failure demo: seeded work order "Bruit bizarre").
- Each status change fires `App\Events\WorkOrderAnalysisUpdated` (`ShouldBroadcastNow`) on private channel `workshop`
  (`routes/channels.php`: staff only). React listens with `useEcho` in `work-orders/index.tsx` and reloads only the
  `workOrders` prop + shows a toast.
- Failed jobs: `php artisan queue:failed`, retry with `php artisan queue:retry all` (or a job uuid).
- Tests: use `Queue::fake()`, `Event::fake()`; broadcasting is `null` in phpunit.xml.

## LLM integration (TP4)

- Ollama local (`http://localhost:11434`), model `qwen3.5:2b` (vision-capable). Machine: 8 GB RAM, Intel Iris Xe →
  CPU inference; if eval rate < 5 tokens/s, switch `OLLAMA_MODEL=qwen3.5:0.8b` (more errors).
- Laravel AI SDK (`laravel/ai`), `config/ai.php`: `default` = `env('AI_PROVIDER','ollama')`, model from `OLLAMA_MODEL`.
  No model name / URL in PHP code — `.env` only. After editing `.env`: restart `composer run dev` (workers keep env).
- Agent `App\Ai\Agents\WorkOrderDiagnostician`: French instructions (vehicle + symptoms + OBD codes + optional
  document → ≤ 3 sentences, last line `CONFIANCE: <0-100>`), `#[Temperature(0.2)]`, `#[Timeout(120)]`,
  `providerOptions()` sends `think => false` to Ollama (Qwen thinking = minutes + thousands of tokens).
- (TP4 used a `CONFIANCE:` regex; replaced by structured output in TP5, see below.)
- Nested timeouts: diagnosis 120 s + assistant 2×60 s < job `#[Timeout(300)]` (ignored on Windows: no pcntl) <
  `DB_QUEUE_RETRY_AFTER=330`.
  Job: `#[Tries(3)] #[Backoff(10)]`. cURL error 7 = Ollama stopped; 28 = too slow; 404 = model not pulled.
- Reference cases: `php artisan db:seed --class=AiDemoSeeder` (also called by `DatabaseSeeder`). Expected ranking:
  Peugeot 208 (precise symptoms + P0300/P0302) > Renault Clio (clear, no codes) > Kia Picanto (vague).
- Attachments: "Document" button (staff) → `POST /work-orders/{workOrder}/attachment` (pdf/jpg/png, 5 MB) →
  `storage/app/private/work-order-documents`. `App\Ai\DocumentReader`: digital PDF → text (smalot/pdfparser,
  6,000 chars max); scanned PDF → first page as PNG (Poppler `pdftoppm`, `PDFTOPPM_PATH` in `.env`, forward
  slashes); photo → resized to 1,200 px (GD). Never attach the PDF itself: Ollama only accepts text and images.
- Fixtures (fictitious): `tests/fixtures/rapport-obd-208.pdf` (digital), `rapport-scanne-clio.pdf` (scanned),
  `photo-tableau-de-bord.jpg` (2400×1600 photo).
- Tests never call Ollama: `WorkOrderDiagnostician::fake([...])` + `assertPrompted()`. Pest-style tests in
  `tests/Feature` are bound to `Tests\TestCase` via `tests/Pest.php`.

## Structured output & tools (TP5)

Rule: the model proposes, the code checks, the human decides. The schema guarantees the shape, never the truth.

- `WorkOrderDiagnostician` implements `HasStructuredOutput`: schema `confidence` (int 0-100), `probable_causes`,
  `checks`, `summary` → columns `ai_confidence`, `ai_causes`, `ai_checks`, `ai_diagnosis`. No regex anymore.
- The recommendation is NOT asked from the model: `WorkOrder::recommendationFor()` computes it from the confidence
  (`ACTION_THRESHOLD=60` → `intervention`, `REVIEW_THRESHOLD=35` → `a_verifier`, else `insuffisant`).
- Second agent `WorkshopAssistant` (+ tool `App\Ai\Tools\ProposeAppointment`), called by `AnalyzeWorkOrder` after the
  diagnosis, wrapped in try/catch (a failure there must not redo the diagnosis). Separate agent because Ollama forces
  the schema answer from the first token, so a structured agent never calls tools.
- Tool guard-rails in `handle()` (not in the prompt): refuses below the threshold, refuses a closed work order,
  no duplicate; the model only supplies a `motif`. It writes `proposal_status=proposed` +
  `proposed_appointment_at` (next weekday 10:00). Only staff confirm: `POST /work-orders/{workOrder}/appointment`
  → `proposal_status=confirmed` and `scheduled_at` set.
- Tool calls are logged in `storage/logs/laravel.log` ("Outil ProposeAppointment pour l'ordre ...").
- Evaluation: `php artisan ai:evaluate [--runs=3]` over `tests/fixtures/evaluation.php` (bounds written BEFORE running).
  Exit code 0 = success. Rerun when the prompt, model or settings change. Never adjust bounds to fit the scores.
  - Run 1 (qwen3.5:2b, first prompt): FAILED, ranking respected 1/3 (Clio and Picanto tied at 30; 208 gave 45 once).
  - Run 2 (qwen3.5:2b, prompt with calibration ranges): passed, ranking 3/3 (208: 65,65,65; Clio: 35,35,35;
    Picanto: 25,25,15). 2026-12-28.
- Tests: `WorkOrderDiagnostician::fake([[...]])` (array = structured response), `WorkshopAssistant::fake()`; tool
  tests call `handle()` directly with `Laravel\Ai\Tools\Request`.
- Windows gotcha: PowerShell 5 `Set-Content` rewrites files as ANSI. Use the edit tools or `[IO.File]::WriteAllText`
  with UTF-8 for files containing accents.

## Conventions

- Don't copy names from the course example (TalentPilot); use the GarageMind domain names above.
- API routes are named with the `api.` prefix; web routes have no prefix.
- Use PHP enums (`app/Enums`) for `role`, `status`, `priority`, `fuel_type`, `category` and cast them in models.
- Monetary values: `decimal(10,2)`, cast as `decimal:2`.
