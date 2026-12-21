# LandingAI parser

Requested upstream by the planned resource-search package (draft spec AC 89-90, shape D-003). Decisions D1-D10 in `shape.md` were decided during build, pending owner review.

## Goal

A host can read documents with LandingAI's Agentic Document Extraction (DPT-2) by naming the `landing-ai` parser, small files at once and large ones as LandingAI parse jobs polled by the parse's own run, into Tarmac's grounded blocks. And a host can register a file that is already on one of its disks as a Tarmac document without copying it.

## Acceptance criteria

1. `tarmac.parsers` ships `landing-ai` => `LandingAiParser`, which implements `Parse\Contracts\Parser`; config has a documented `landing_ai` section (`key`, `url`, `model`, `mode`, `sync_max_bytes`, `timeout`, `connect_timeout`, `retry.times`, `retry.sleep_ms`).
2. A document within `sync_max_bytes` (mode `auto`) is sent once to `POST {url}/v1/ade/parse` as multipart `document` with `model`, a Bearer key and JSON accepted, and its parse completes in `begin()` with no polling.
3. The sync response maps to blocks: chunks in order, 1-based page from the 0-based `grounding.page`, a measured box from `left/top/right/bottom`, the type from `grounding[id].type` or the chunk `type` (shape D7), confidence from `grounding[id].confidence`, text without `<a id>` anchors and `<::…::>` wrappers, an HTML table as a Markdown table; `page_count` from `metadata.page_count`; usage records pages (and failed pages when LandingAI reports any).
4. A document over `sync_max_bytes`, any document in mode `async`, or a document the sync endpoint refuses as over its limit (413, or 422 "must not exceed") starts a job at `POST {url}/v1/ade/parse/jobs`; `begin()` answers a `PendingParse` with the `job_id`.
5. `poll()` answers null while the job is `pending` or `processing`; on `completed` it maps `data`, or fetches the JSON at `output_url` (without the API key) when `data` is null; on `failed` or `cancelled` the parse fails with the job id and LandingAI's `failure_reason`.
6. Mode `sync` never starts a job: an over-limit refusal fails the parse with a message.
7. Failures fail the parse with a message and never leak the key: a missing key names `tarmac.landing_ai.key`; HTTP errors and connection failures are wrapped in `ParserException` (previous kept); 429 and 503 are retried up to `retry.times` before failing; a response without chunks is an unreadable result.
8. `Tarmac::adopt($disk, $path, $name, $mimeType = null, $user = null)` (facade docblock included) runs `AdoptDocumentAction`: it records a document on that disk and path without copying the file, with bytes and sha256 read by streaming, the content type detected from the file (the given type used only when detection is `application/octet-stream`), and `adopted` true; it dispatches `DocumentAdoptingActionEvent` and `DocumentAdoptedActionEvent`.
9. Adoption refuses, with a field-keyed `ValidationException` and no record: an unknown disk, a missing file, a file over `documents.max_bytes`, a type outside `documents.mimes`.
10. Deleting an adopted document deletes its record, parses and blocks but leaves the file on its disk; deleting an uploaded document still deletes its file.
11. An adopted document parses like an uploaded one (proved with the `landing-ai` parser over a fake HTTP API).
12. `composer test` passes: the parity arch test lists `AdoptDocumentAction` as internal; README and CHANGELOG describe the parser, its config and `adopt()`; the new migration is announced.

## Design

**Parse domain**

- `Contracts\LandingAiClient` (plain arrays in and out):
  - `parse(DocumentModel $document): array` — the `ParseResponse`. Throws `SyncLimitException` when LandingAI refuses the document as over the sync limit.
  - `start(DocumentModel $document): string` — the job id.
  - `job(string $id): array{status: string, result: array<string, mixed>|null, failure: string|null}` — `result` is `data`, or the JSON fetched from `output_url`, once `completed`.
- `Services\HttpLandingAiClient` — the only class that talks to LandingAI, with `Illuminate\Http\Client\Factory`. Reads `tarmac.landing_ai.*` per call (Octane-safe). Attaches the document as a stream from `DocumentStore::stream()`. Retries only 429/503. Wraps `ConnectionException` / `RequestException` in `ParserException::forProvider('LandingAI', <operation>, $e)`. Bound as a singleton in `ParseServiceProvider::register()`.
- `Services\LandingAiParser implements Parser` — mode and size decide sync or job (shape D3); maps through `LandingAiBlocks`.
- `Services\LandingAiBlocks` — `map(array $response): ParsedDocument` (shape D7), with an HTML-table-to-Markdown conversion through `DOMDocument`.
- `Exceptions\SyncLimitException` (final, extends `TarmacException`, `forDocument(string $service, string $reason)`).
- `ParserException::forMissingSetting()` is reused for a missing key.

**Document domain**

- `Data\AdoptDocumentData` (`disk`, `path`, `name`, `mimeType`; `rules()`).
- `Actions\AdoptDocumentAction` — starting/finished events (`DocumentAdoptingActionEvent`, `DocumentAdoptedActionEvent`), guards as `ValidationException`, create inside `DB::transaction()` (as `StoreDocumentAction`).
- `DocumentStore` gains `stream(DocumentModel)` (a read stream) and `inspect(string $disk, string $path): array{bytes: int, sha256: string, head: string}|null` (streams, hashes incrementally), plus `hasDisk(string)`.
- `DocumentModel` gains `adopted` (bool cast). `DeleteDocumentAction` keeps the file of an adopted document.
- Migration `2026_01_01_000001_add_adopted_to_tarmac_documents_table.php` adds `adopted boolean default false`.

**Entry point**: `Tarmac::adopt()` and the facade's `@method`.

**Config**: `landing_ai` section (shape D9); `parsers` gains `landing-ai`. `env()` only there.

**Departures from standards**: none planned. Actions use `DB::transaction()` as every Tarmac action does today (Tarmac has no `database.connection` setting yet; not this spec's change).

## Out of scope

- Heading levels on blocks and `ParseModel::pageMarkdown()` (requester's AC 91, nice to have).
- ADE Gen2 / DPT-3, ADE Extract / Split / Section, zero-data-retention `output_save_url`, `document_url` upload.
- An HTTP route or MCP tool for adoption; showing `adopted` in the API resource.
- Changing the poll limits per parser: a long job needs `tarmac.limits.poll_attempts` x `poll_seconds` above its run time (README says so).

## Risks and open questions

- Not verified against the live API: fixtures follow the published OpenAPI schema and the legacy app's observed refusals. The exact 422 text for the sync page limit is taken from the legacy app ("must not exceed").
- LandingAI's sync byte limit is undocumented; `sync_max_bytes` defaults to 10 MB.
- Credit usage is a float and `usage` holds integers: credits are not recorded.
