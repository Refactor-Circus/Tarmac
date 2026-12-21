# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/Tarmac/compare/v0.3.0...HEAD)

To be released as v0.3.0.

### Added

- Documents: upload, list, show and delete PDFs and images, kept on a private disk.
- Parses: read a document into blocks with their page, box, grounding and confidence, and into Markdown, with the `vision` parser (a Cortex agent on the model of your choice) or the `textract` parser (Amazon Textract).
- Extractions: read the fields of a JSON Schema from a parse with the `tarmac-extractor` Cortex agent; every value cites its blocks and is reviewed against them.
- Analyses of a whole parse: split it into typed documents by page, outline it, or propose a schema for it; an extraction can read one page range.
- A `data-automation` parser (Amazon Bedrock Data Automation), and a vision parser that reads long PDFs a few pages at a call.
- Multipart uploads, an OpenAPI document and a generated TypeScript client.
- An Atrium module: documents, parses with their blocks drawn on the page, extractions with the review of each field, and analyses.
- Each parse, extraction and analysis runs as an Impex flow (`tarmac-parse`, `tarmac-extract`, `tarmac-analyze`).
- A JSON API and MCP tools for every operation, audited by Keen.
- A `landing-ai` parser (LandingAI Agentic Document Extraction, DPT-2): small documents at once, large ones as LandingAI parse jobs the parse polls; configured in `tarmac.landing_ai` (`LANDINGAI_API_KEY`).
- `Tarmac::adopt($disk, $path, $name)` registers a file already on one of the app's disks as a document without copying it; deleting the document leaves the file. It adds a migration, `2026_01_01_000001_add_adopted_to_tarmac_documents_table.php`: hosts that already published Tarmac's migration copy just this file into `database/migrations` before `php artisan migrate`.
- `Tarmac::delete($document)` deletes a document, given as the model or its uuid, with everything read from it; `false` for a uuid no document has. An adopted document's file stays on its disk. Consumers call it rather than the internal `DeleteDocumentAction`.
- Blocks carry a heading `level` (1-6) when their parser knows it (`landing-ai`), in the API's and MCP's block resource too; the parse's Markdown writes headings by it. `ParseModel::pageMarkdown()` gives each page's Markdown by page number. It adds a migration, `2026_01_01_000002_add_level_to_tarmac_blocks_table.php`, to copy as the `adopted` one above.
- `tarmac.keen.history.routes` and `tarmac.keen.history.mcp` (`TARMAC_KEEN_HISTORY_ROUTES`, `TARMAC_KEEN_HISTORY_MCP`, both on by default) serve Tarmac's history route and MCP tool through Keen.

### Changed

- Breaking: requires Keystone `^4.0`, Keen `^4.0`, Impex `^4.0` and Cortex `^4.0`. `dev-main` is now aliased to `0.3.x-dev`.
- Breaking: Keen 4. Keen no longer adds `GET api/tarmac/history` and `list-tarmac-history-tool` itself; Tarmac registers them (`Keen::historyRoutes('tarmac')`, `Keen::historyTools('tarmac')`) behind its `tarmac.keen.history.*` flags. Cortex 4 reads the tools Tarmac's server context serves, so its agents see `tarmac__list-tarmac-history-tool` while `tarmac.keen.history.mcp` is on.
- Breaking: a LandingAI heading's text no longer starts with its Markdown marks (`# Purchase Order 77` is now `Purchase Order 77`, level 1).
- Tarmac no longer loads its migration: hosts publish it with `php artisan vendor:publish --tag=tarmac-migrations` and run it with `php artisan migrate`.
- Keen no longer loads its own migrations either: publish them with `php artisan vendor:publish --tag=keen-migrations` (and Impex's and Cortex's with `impex-migrations` and `cortex-migrations`) before `php artisan migrate`.

### Upgrading

- An app that has already run Tarmac's migration from the package must not run `vendor:publish --tag=tarmac-migrations`: it re-dates the file, and `migrate` would then try to create tables that exist. Copy the migration with its original name instead, so the migrations table already records it:
  
  ```bash
  cp vendor/refactor-circus/tarmac/database/migrations/*.php database/migrations/
  
  
  ```

## [v0.3.0](https://github.com/Refactor-Circus/Tarmac/compare/v0.2.0...v0.3.0) - 2026-12-21

Released as v0.3.0.

### Added

- Documents: upload, list, show and delete PDFs and images, kept on a private disk.
- Parses: read a document into blocks with their page, box, grounding and confidence, and into Markdown, with the `vision` parser (a Cortex agent on the model of your choice) or the `textract` parser (Amazon Textract).
- Extractions: read the fields of a JSON Schema from a parse with the `tarmac-extractor` Cortex agent; every value cites its blocks and is reviewed against them.
- Analyses of a whole parse: split it into typed documents by page, outline it, or propose a schema for it; an extraction can read one page range.
- A `data-automation` parser (Amazon Bedrock Data Automation), and a vision parser that reads long PDFs a few pages at a call.
- Multipart uploads, an OpenAPI document and a generated TypeScript client.
- An Atrium module: documents, parses with their blocks drawn on the page, extractions with the review of each field, and analyses.
- Each parse, extraction and analysis runs as an Impex flow (`tarmac-parse`, `tarmac-extract`, `tarmac-analyze`).
- A JSON API and MCP tools for every operation, audited by Keen.
- A `landing-ai` parser (LandingAI Agentic Document Extraction, DPT-2): small documents at once, large ones as LandingAI parse jobs the parse polls; configured in `tarmac.landing_ai` (`LANDINGAI_API_KEY`).
- `Tarmac::adopt($disk, $path, $name)` registers a file already on one of the app's disks as a document without copying it; deleting the document leaves the file. It adds a migration, `2026_01_01_000001_add_adopted_to_tarmac_documents_table.php`: hosts that already published Tarmac's migration copy just this file into `database/migrations` before `php artisan migrate`.
- `Tarmac::delete($document)` deletes a document, given as the model or its uuid, with everything read from it; `false` for a uuid no document has. An adopted document's file stays on its disk. Consumers call it rather than the internal `DeleteDocumentAction`.
- Blocks carry a heading `level` (1-6) when their parser knows it (`landing-ai`), in the API's and MCP's block resource too; the parse's Markdown writes headings by it. `ParseModel::pageMarkdown()` gives each page's Markdown by page number. It adds a migration, `2026_01_01_000002_add_level_to_tarmac_blocks_table.php`, to copy as the `adopted` one above.
- `tarmac.keen.history.routes` and `tarmac.keen.history.mcp` (`TARMAC_KEEN_HISTORY_ROUTES`, `TARMAC_KEEN_HISTORY_MCP`, both on by default) serve Tarmac's history route and MCP tool through Keen.

### Changed

- Breaking: requires Keystone `^4.0`, Keen `^4.0`, Impex `^4.0` and Cortex `^4.0`. `dev-main` is now aliased to `0.3.x-dev`.
- Breaking: Keen 4. Keen no longer adds `GET api/tarmac/history` and `list-tarmac-history-tool` itself; Tarmac registers them (`Keen::historyRoutes('tarmac')`, `Keen::historyTools('tarmac')`) behind its `tarmac.keen.history.*` flags. Cortex 4 reads the tools Tarmac's server context serves, so its agents see `tarmac__list-tarmac-history-tool` while `tarmac.keen.history.mcp` is on.
- Breaking: a LandingAI heading's text no longer starts with its Markdown marks (`# Purchase Order 77` is now `Purchase Order 77`, level 1).
- Tarmac no longer loads its migration: hosts publish it with `php artisan vendor:publish --tag=tarmac-migrations` and run it with `php artisan migrate`.
- Keen no longer loads its own migrations either: publish them with `php artisan vendor:publish --tag=keen-migrations` (and Impex's and Cortex's with `impex-migrations` and `cortex-migrations`) before `php artisan migrate`.

### Upgrading

- An app that has already run Tarmac's migration from the package must not run `vendor:publish --tag=tarmac-migrations`: it re-dates the file, and `migrate` would then try to create tables that exist. Copy the migration with its original name instead, so the migrations table already records it:
  
  ```bash
  cp vendor/refactor-circus/tarmac/database/migrations/*.php database/migrations/
  
  
  ```

## [v0.2.0](https://github.com/Refactor-Circus/Tarmac/compare/v0.1.0...v0.2.0) - 2026-12-18

### Changed

- Tarmac no longer loads its migration: hosts publish it with `php artisan vendor:publish --tag=tarmac-migrations` and run it with `php artisan migrate`.
- Requires Keen `^3.1`, which no longer loads its own migrations either: publish them with `php artisan vendor:publish --tag=keen-migrations` (and Impex's and Cortex's with `impex-migrations` and `cortex-migrations`) before `php artisan migrate`.
- `main` is aliased as `0.2.x-dev`.

### Upgrading

- An app that has already run Tarmac's migration from the package must not run `vendor:publish --tag=tarmac-migrations`: it re-dates the file, and `migrate` would then try to create tables that exist. Copy the migration with its original name instead, so the migrations table already records it: `cp vendor/refactor-circus/tarmac/database/migrations/*.php database/migrations/`. Do the same for Keen's (see Keen v3.1.0).
