# LandingAI parser — Shaping Notes

## Scope

A change to Tarmac, asked for upstream by the planned resource-search package (working name Almanac; its draft spec AC 89-90 and shape D-003):

1. **A `landing-ai` parser** (AC 89). It implements `Parse\Contracts\Parser` against LandingAI's Agentic Document Extraction (ADE) Parse API, model DPT-2 (`dpt-2-latest`, configurable):
   - `begin()` parses small documents synchronously (`POST /v1/ade/parse`) and answers a `ParsedDocument`;
   - larger documents, and any document the sync endpoint refuses as over its limit, become an ADE parse job (`POST /v1/ade/parse/jobs`) and `begin()` answers a `PendingParse` holding the job id;
   - `poll()` reads the job (`GET /v1/ade/parse/jobs/{job_id}`), fetching the result from `output_url` when LandingAI stored it there;
   - blocks keep the page (1-based), the box (`grounding: measured`), the type and LandingAI's confidence.
2. **Store by path** (AC 90). `Tarmac::adopt(string $disk, string $path, string $name, ?string $mimeType = null)` registers a file already on a disk as a document without copying it; size and sha256 are streamed; `documents.max_bytes` and `documents.mimes` still apply. Deleting an adopted document never deletes its file.

Not in scope: AC 91 (heading levels on blocks, `ParseModel::pageMarkdown()`), marked "nice to have" by the requester; LandingAI ADE Gen2 / DPT-3 (`/v2/parse`); LandingAI Extract, Split, Section; an HTTP route or MCP tool for adoption.

## Decisions

All decided during build, pending owner review (the owner could not be asked).

- **D1. ADE Gen1 with DPT-2, not Gen2 / DPT-3.** The requester names DPT-2 and `dpt-2-latest` (parity with the OCR cache built on it, host-glue §5). Gen2 has a different response (a `structure` tree, `xmin/ymin/xmax/ymax` boxes, 1-based pages, no `confidence`) and is a later parser of its own (`landing-ai-v3` or a `generation` setting), not a mode of this one. The model is config (`tarmac.landing_ai.model`).
- **D2. Laravel's HTTP client behind a contract.** `Parse\Contracts\LandingAiClient` with one adapter, `Services\HttpLandingAiClient` (architecture/container-bindings), no SDK. The adapter returns plain arrays. Tests drive the real adapter through `Http::fake()` with responses shaped like LandingAI's OpenAPI schema; nothing calls the API.
- **D3. Sync or job: by size, then by refusal.** `tarmac.landing_ai.mode`: `auto` (default), `sync` or `async`. In `auto`, a document over `sync_max_bytes` (default 10 MB) goes straight to a job; otherwise the sync call is tried, and a refusal for being over the sync limit (HTTP 413, or 422 whose body says the document "must not exceed" a limit; LandingAI documents a 100-page cap on sync parse and answers 422 over it) starts a job instead. Tarmac does not count PDF pages itself: it has no PDF reader, and the refusal costs nothing.
- **D4. Polling, not a webhook.** ADE Gen1 parse jobs offer no callback (the OpenAPI request has only `output_save_url`), and Tarmac's convention is a `PendingParse` the `tarmac-parse` flow polls. The flow is an Impex run: it sleeps between polls and is replayed from its history, so a restarted worker resumes polling the same job id instead of starting a new job (`BeginParse` is tried once). That is the "resumable" the requester asks for.
- **D5. Job outcomes.** `pending` and `processing` are "not yet"; `completed` maps `data`, or the JSON at `output_url` (results over 1 MB; a presigned URL fetched without our key); `failed` and `cancelled` fail the parse with LandingAI's `failure_reason`. A completed parse with `metadata.failed_pages` stays completed and records the count in `usage.failed_pages` (HTTP 206 is "some pages failed"): the review of extractions already marks a value nothing backs.
- **D6. Retries.** Only 429 and 503 are retried in-process (`retry.times`, default 2, with `retry.sleep_ms` backoff, or `Retry-After`); a timeout or another failure fails the step at once. `BeginParse` runs once, so a sync parse is never paid for twice; `PollParse` is a read and keeps Impex's retries.
- **D7. Block mapping.** Chunks keep LandingAI's reading order. Type comes from the top-level `grounding[id].type` when present (finer: `chunkTitle`, `chunkPageHeader`, ...), else from the chunk's `type`. `text`→text, `chunkTitle`→heading, `table`→table, `figure`/`logo`/`card`/`attestation`/`scan_code`→figure, `chunkForm`/`chunkKeyValue`→form, `marginalia`/`chunkPageHeader`→header when it sits in the top half of the page else footer, `chunkPageFooter`/`chunkPageNumber`→footer, anything else `other`. Text is the chunk's Markdown without LandingAI's `<a id=…></a>` anchors and with `<::…::>` figure tags unwrapped; Markdown heading marks are kept (the requester's chunker reads them until AC 91). An HTML table becomes a Markdown table, as Tarmac's blocks promise. Boxes: `left/top/right/bottom` fractions become `Box::fromFractions(left, top, right-left, bottom-top)`; pages are 0-based in Gen1 and become 1-based.
- **D8. Upload by stream.** The adapter attaches the document as a stream read through `DocumentStore` (the only code that touches a file), so a large document is not held in memory. `document_url` (letting LandingAI fetch a presigned URL) is left for later.
- **D9. Config.** One new `landing_ai` section of `config/tarmac.php`: `key` (`LANDINGAI_API_KEY`), `url` (`TARMAC_LANDING_AI_URL`, default `https://api.va.landing.ai`; EU `https://api.va.eu-west-1.landing.ai`), `model` (`TARMAC_LANDING_AI_MODEL`, `dpt-2-latest`), `mode`, `sync_max_bytes`, `timeout`, `connect_timeout`, `retry`. A missing key fails the parse with a message naming the setting.
- **D10. Adoption is internal, and the file stays the host's.** `AdoptDocumentAction` (Data, starting and finished events, a transaction, audited by Keen like a store) has no route or tool: it reads any path on any disk the app has, which only trusted code may ask for. It is added to `parityGaps()`'s internal list. A new boolean `adopted` column (new migration `2026_01_01_000001_…`) makes `DeleteDocumentAction` keep the file. Content type is detected from the file's first bytes; the caller's `mimeType` is used only when detection says `application/octet-stream`. The API resource does not change (no OpenAPI or client churn).

## Context

- Requirements: the host app's `docs/agent/product/parity/new-packages/resource-search/` `spec.md` AC 87-91, `shape.md` D-003, `host-glue.md` (`TARMAC_PARSER=landing-ai`, `LANDINGAI_API_KEY`, large catalogs of about 600 pages), `meta.yml` `depends_on_upstream`.
- Prior art: the legacy app `app/Domains/DocumentParsing` (`LandingAiParseService`: Bearer auth, 429/503-only retries, "must not exceed" as the over-limit refusal, 0..1 boxes), an earlier internal app `app/Services/LandingAi/LandingAiClient.php`. See references.md.
- LandingAI docs (read 2026-12-18): OpenAPI <https://docs.landing.ai/ade/va_openapi_ade2.json>; Parse <https://docs.landing.ai/ade/parse.md>; Parse Jobs <https://docs.landing.ai/ade/ade-parse-async.md>; rate limits <https://docs.landing.ai/ade/ade-rate-limits.md>; chunk types <https://docs.landing.ai/ade/ade-chunk-types.md>; Gen1 to Gen2 <https://docs.landing.ai/dpt3/migration-guide.md>.
- Product docs: `docs/agent/product/` does not exist in Tarmac.
- No visuals: no UI surface (the Atrium module lists parsers by name from the API, unchanged).

## Standards

- architecture/configuration: a new documented `landing_ai` config section; `env()` only there; cast and default every read.
- architecture/container-bindings: the LandingAI HTTP API behind a contract and one adapter, bound in the Parse provider.
- errors/exceptions: vendor failures wrapped in `ParserException` with the previous kept; a new final exception for the sync limit.
- actions/actions-events, data/data-objects, actions/domain-guards: `AdoptDocumentAction` and its Data; refusals as `ValidationException`.
- architecture/public-api: `Tarmac::adopt()` on the entry point and the facade docblock.
- models/migrations, models/models: the `adopted` column and its cast.
- testing/test-layers, testing/arch-tests: action tests and parser tests with fakes; the parity arch test's internal list.
