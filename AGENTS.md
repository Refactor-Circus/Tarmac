# Tarmac

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `refactor-circus/tarmac`.
- Add only the files and dependencies needed for the package behavior being implemented.
- Prefer explicit Laravel package code over helper abstractions unless the extension point is real.
- Keep tests focused on observable package behavior through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.

## Role in the suite

- Tarmac is the suite's document extraction: it parses PDFs and images into grounded blocks and extracts schema-defined fields that cite them. A JSON API plus MCP tools, with no Blade screens, views or translations. It ships its Atrium front-end module (JS only). It requires Keystone 3, Keen 4, Impex 3 and Cortex 3; Almanac uses it. Its history route and MCP tool are served through Keen (`Keen::historyRoutes()` in the provider, `Keen::historyTools()` in `TarmacServer::createContext()`), behind `tarmac.keen.history.*`. App code deletes documents with `Tarmac::delete()`, never the internal action.
- Domains: `Document` (uploads, and `DocumentStore`, the only code that touches a document's file), `Parse` (parsers, blocks, the parser agent, the `tarmac-parse` flow), `Extraction` (the schema subset, the extractor agent, the review, the `tarmac-extract` flow), `Analysis` (splits, outlines and proposed schemas of a whole parse: one model with a `kind`, one analyzer and agent per kind, the `tarmac-analyze` flow).
- **A value is trusted only as far as the document backs it.** `Extraction\Services\FieldReviewer` checks every extracted field against the blocks it cites, deterministically, and never asks a model for a confidence. Keep it that way: a new reason is a new `ReviewReason` and a new check there, with a case in `tests/Feature/Extraction/ExtractionTest.php`.
- A parse and an extraction are each one Impex run, started by a listener on the request action's finished event (`StartParse`, `StartExtraction`) through `Support\FlowRunner`, which tags the run with its record and starts one run per record. The flows' steps (`Flows\Steps`) are plain classes with `execute()`; they store results through `SettleParseAction` / `SettleExtractionAction`, which never change a settled record. A failed run settles its record as failed (`FailParse`, `FailExtraction` listen for Impex's `RunFailed`). An extraction asked for before its parse completes waits for it (`ContinueExtractions`).
- Steps that call a model are tried once (`->tries(1)`): a retry would spend its tokens again. Flows must stay deterministic: clock reads and config reads go through `sideEffect()`.
- An analyzer's agent answers in small pieces (a type per page, a level per heading) and the structure is built in code (`Splitter::segments()`, `Outliner::nest()`), so it always covers the parse; what cannot be tied to the parse marks the analysis `needs_review`. `SchemaBuilder` accepts only a schema `FieldSchema::problems()` passes.
- Parsers implement `Parse\Contracts\Parser` and are named in `tarmac.parsers` or added with `Tarmac::parsers()->extend()`. `begin()` answers at once or returns a `PendingParse` the flow polls. Only the `Aws*Client` classes name the AWS SDK (`tests/ArchTest.php`), which is a suggestion, not a requirement. `landing-ai` calls LandingAI over Laravel's HTTP client, only through `HttpLandingAiClient` (the `LandingAiClient` contract); its tests fake HTTP with the OpenAPI-shaped fixtures in `tests/Fixtures/landing-ai`. `VisionParser` reads a PDF a few pages at a call, all in one step.
- `ParserAgent` (`tarmac-parser`), `ExtractorAgent` (`tarmac-extractor`), `SplitterAgent`, `OutlinerAgent` and `SchemaAgent` are Cortex concrete agents with structured output and no tools. Their provider and model come from `tarmac.models`.
- `SettleParseAction`, `SettleExtractionAction` and `SettleAnalysisAction` are internal (no route or tool), and so is `AdoptDocumentAction` (it reads any path on any disk); `parityGaps()` in `tests/Pest.php` names them. An adopted document's file is the host's: `DeleteDocumentAction` leaves it. Their events are `UnauditedActionEvent`s.
- Actions extend Keystone's `Action`, take `final readonly` Data, dispatch a starting and a finished event, and write inside `DB::transaction()`. Requests extend `Http\Requests\Request` / `Mcp\Requests\Request` (Keystone's, plus `holds()` and the record lookups). Records are addressed by uuid (`Support\Concerns\HasPublicUuid`), blocks by their reference within a parse.
- Blocks are inserted in bulk by `SettleParseAction`, so no model event fires for them.
- OpenAPI and the client: `composer client:generate` after changing a route, rule or resource, and commit `openapi.json` and `client/`; `tests/Feature/OpenApiTest.php` fails on a stale export. Only the workbench names Scramble.
- Atrium module: the Vue sources in `atrium/` build into the committed `dist/atrium/`, which `extra.atrium` declares; what it adds to Atrium is `atrium/src/integration.json`, never PHP. Its components compose Nuxt UI (no raw `<button>`, `<input>`, `<table>`; a test enforces it). After changing `atrium/` or the client: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`, and commit `dist/atrium/`; `tests/Feature/AtriumModuleTest.php` fails on a stale build.
- Tables are named through `Support\Tables`; `tests/Feature/PackageTest.php` reruns against renamed tables.
- Not verified against a live model provider, a live Textract or LandingAI's live API: every agent answer in the suite is scripted, Textract and Bedrock Data Automation are fake clients, and LandingAI is faked HTTP.

## Quick Commands

- Full validation: `composer test`
- Formatting check: `composer lint:check`
- Static analysis: `composer analyse`
- Pest tests: `composer test:unit`
- Workbench build: `composer build`
- Workbench server: `composer serve`
- OpenAPI document and TypeScript client: `composer client:generate`
- Atrium module: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`

## Local Skills

- `package-scaffold`: use when adding package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing package tests with Pest 5 and Orchestra Testbench.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-generate-skill`: use when updating the bundled Boost skill from the package implementation, README, and examples.

<!-- ring-master:start -->
## Ring Master

- Specs, product docs and local standards live in `docs/agent/`. Shared standards come from `vendor/` through `docs/agent/standards.index.yml`; read the matching standards before changing code.
- Workflow: `/ring-master-shape-spec` → `/ring-master-write-spec` → `/ring-master-create-tasks` → `/ring-master-implement` → `/ring-master-verify-spec`.
- Done means `composer test` passes. When work must break a standard, add a row to `docs/agent/standards-feedback.md`.
- Keep this checkout on `main`: other packages' jobs build against it. Never switch branches, commit or stash here; do any change that is not a factory job (which makes its own) in a worktree beside the package: `git worktree add ../<Package>--<slug> -b <branch> origin/main`, removed once it is merged.
<!-- ring-master:end -->
