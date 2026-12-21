# Delete API and Keen 4 — Shaping Notes

## Scope

A follow-up to `2026-12-18-1307-landingai-parser`, built on top of that branch (merged in first). The owner needs no backwards compatibility.

1. **Public delete.** `Tarmac::delete()` on the entry point and facade, wrapping `DeleteDocumentAction`, so consumers (Almanac's purge) stop calling the internal action. An adopted document's file stays where it is. Documented in the README and the Boost skill.
2. **Heading levels and page Markdown** (the requester's AC 91, "nice to have", left out of the LandingAI spec). Blocks report a heading level when the parser knows it; `ParseModel::pageMarkdown()` gives each page's Markdown.
3. **Keen 4.** Keen no longer injects a package's history route and MCP tool. Tarmac opts in: `tarmac.keen.history.routes` / `.mcp` (strict booleans, on by default since both surfaces sit behind `auth:api`), `Keen::historyRoutes('tarmac')` inside Tarmac's API route group, `Keen::historyTools('tarmac')` in `TarmacServer::createContext()`. Require `refactor-circus/keen` `^4.0`. Replace any `redact()` with `redactFor()`; fix the tests that expected injection.
4. **Tests make no stray HTTP.** `Http::preventStrayRequests()` in the test base, so no test can reach LandingAI (or anything else) for real.

Out: Almanac's switch to `Tarmac::delete()` (an Almanac spec); a delete-by-path API; heading levels from Textract, Data Automation or the vision parser (see D4).

## Decisions

All decided during build, pending owner review.

- **D1. `Tarmac::delete(DocumentModel|string $document): bool`.** Takes the model or its uuid (Almanac's purge holds uuids). Returns `true` when it deleted a document, `false` when no document has that uuid, so a purge that runs twice does not fail. Like the rest of `Tarmac::`, it is app code: no policy check. It delegates to `DeleteDocumentAction`, which already deletes the parses, blocks, extractions and analyses (cascade), keeps an adopted file and announces the deletion (`DocumentDeletingActionEvent` / `DocumentDeletedActionEvent`, so Keen records `document.deleted`).
- **D2. Heading level is a nullable `level` (1-6) on blocks.** A `ParsedBlock` constructor argument (`?int $level = null`), a nullable `level` column (new migration `2026_01_01_000002`, following the `adopted` one), cast on `BlockModel`, and `level` in `BlockResource` (so `openapi.json` and the client are regenerated). Only title and heading blocks carry one; anything outside 1-6 is dropped (null).
- **D3. LandingAI headings take their level from their Markdown marks, and lose the marks.** A chunk `## Section` becomes a heading block with `level: 2` and text `Section`. The landingai spec kept the marks only until AC 91; with the level on the block the text is clean, extraction citations match the words, and the parse's Markdown no longer doubles the marks (`## ## Section`). A heading without marks has no level.
- **D4. Other parsers report no level.** Textract (`LAYOUT_TITLE`/`LAYOUT_SECTION_HEADER`) and Data Automation say title vs heading, not depth; the vision parser's agent schema has no level and changing its prompt is a versioned-prompt change of its own. They keep `level: null`; consumers fall back to the type (as the requester's chunker already does).
- **D5. Markdown uses the level.** `MarkdownAssembler` writes a heading with a level as that many `#`; without one, a title stays `#` and a heading `##`.
- **D6. `ParseModel::pageMarkdown(): array<int, string>`.** Keyed by page number (from 1), one entry for every page up to `page_count` (an empty string for a page with nothing but furniture), each page's blocks assembled as the parse's Markdown is, without the `<!-- page n -->` comments. A parse without blocks (pending or failed) answers `[]`. Built by `MarkdownAssembler::pages()` from the stored blocks (`BlockModel::toParsedBlock()`).
- **D7. History flags under `tarmac.keen.history`.** `routes` (`TARMAC_KEEN_HISTORY_ROUTES`) and `mcp` (`TARMAC_KEEN_HISTORY_MCP`), boolean-coerced, default `true`: both surfaces are signed-in only (`auth:api`) and Tarmac's history rule refuses guests. Keen reads them strictly (`=== true`). `tarmac.audit.enabled` still switches recording off.
- **D8. Route from the provider.** `TarmacServiceProvider::boot()` calls `$this->loadApiRoutesFrom(fn () => Keen::historyRoutes('tarmac'))`, so the route sits in Tarmac's group (prefix, middleware, `tarmac.` names) like the domain route files, and follows `tarmac.routes.enabled` and `route:cache`.
- **D9. Tool from the server.** `TarmacServer::createContext()` sets `$this->tools = [...self::TOOLS, ...Keen::historyTools('tarmac')]` before the parent builds the context (Keen's documented form). `TOOLS` stays the declared list.
- **D10. Cortex no longer offers `tarmac__list-tarmac-history-tool`.** Cortex 3.2 pulls a package's `TOOLS` constant and `McpHooks` tools; Keen 4 adds the history tool to neither, so it leaves Cortex's registry. Tarmac does not add it to `TOOLS` (Keen's guide says not to declare it). The test asserts the new state; whether Cortex should pick up context-only tools is Cortex's (or Keystone's "packages own their MCP tools") question.
- **D11. No `redact()` to replace.** Tarmac registers no audit redaction; nothing to change there.
- **D12. Local install.** Keen 4.0 and the Keystone JSON-objects fix are unreleased: the gitignored `composer.local.json` links `../Keen--2026-12-18-1750-history-is-opt-in-per-package` as `4.0.0` (aliased `as 3.99.0`, because Cortex 3.2 and Impex 3.0 still require `keen ^3.0`) and `../Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects` as `3.99.0`. The committed `composer.json` requires `keen ^4.0`; CI resolves once Keen 4.0, and Cortex/Impex releases that allow it, are tagged.

## Context

- Base: `ring-master/2026-12-18-1307-landingai-parser` (LandingAI parser, `Tarmac::adopt()`, the `adopted` column).
- Requester: the host app's `docs/agent/product/parity/new-packages/resource-search/spec.md` AC 91 ("blocks report a heading level when the parser knows it, and `ParseModel::pageMarkdown(): array<int,string>`"); its chunker reads `#` marks or Tarmac's level (spec line 153). Almanac's `PurgeDocumentAction` calls `DeleteDocumentAction` directly today.
- Keen 4: `../Keen--2026-12-18-1750-history-is-opt-in-per-package` `UPGRADE.md` "Upgrading to 4.0 from 3.x", `src/Keen.php` (`servesHistory`, `historyRoutes`, `historyTools`).
- No UI surface; no visuals.

## Standards

- architecture/public-api — `Tarmac::delete()` and its facade line.
- architecture/configuration — the `keen.history` section of `config/tarmac.php`.
- architecture/service-providers — the history route and tool as optional surfaces behind strict flags.
- actions/actions-events — the delete goes through the existing action and its events.
- models/migrations — the `level` column migration.
- models/models — `level` cast and docblock on `BlockModel`; `ParseModel::pageMarkdown()`.
- http/resources — `level` on `BlockResource`.
- http/routes — the history route inside Tarmac's group.
- testing/test-layers — feature tests for each change.
