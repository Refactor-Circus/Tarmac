# Delete API and Keen 4

## Goal

Give consumers a public way to delete a Tarmac document, give the requester's chunker heading levels and per-page Markdown (its AC 91), move Tarmac onto Keen 4's opt-in history, and keep every test off the network.

## Acceptance criteria

1. `Tarmac::delete($document)` deletes a document given as a model or as its uuid, with its parses, blocks and extractions, and answers `true`.
2. `Tarmac::delete()` with a uuid no document has answers `false` and changes nothing.
3. `Tarmac::delete()` removes an uploaded document's file and leaves an adopted document's file on its disk.
4. `Tarmac::delete()` announces the deletion through `DocumentDeletingActionEvent` and `DocumentDeletedActionEvent`.
5. The facade declares `delete()` with the entry point's exact signature, and the README and the Boost skill document it.
6. A LandingAI heading chunk (`## Terms`) becomes a heading block with `level` 2 and text `Terms`; a heading without marks has no level; non-heading blocks have no level.
7. Blocks store their level (`tarmac_blocks.level`, nullable), and the API's and MCP's block resource shows it as `level`.
8. The parse's Markdown writes a heading with a level as that many `#`, and keeps `#` for a title and `##` for a heading without one.
9. `ParseModel::pageMarkdown()` answers each page's Markdown keyed by page number from 1, one entry for every page up to `page_count`, without page comments and without running headers or footers; `[]` for a parse with no blocks.
10. With `tarmac.keen.history.routes` true (the default), `GET api/tarmac/history` (`tarmac.history.index`) is served inside Tarmac's API group, guests are refused, the whole history needs `tarmac.audit.view`, and with Tarmac's authorization off any signed-in user reads it.
11. With `tarmac.keen.history.routes` anything but boolean `true`, no history route is registered.
12. With `tarmac.keen.history.mcp` true (the default) and auditing on, Tarmac's server offers `list-tarmac-history-tool` (not declared in `TOOLS`); with the flag off, or `tarmac.audit.enabled` off, it does not.
13. Tarmac requires `refactor-circus/keen` `^4.0`; nothing in Tarmac calls Keen's removed `redact()`.
14. Every feature test runs with `Http::preventStrayRequests()`: a request no fake answers fails the test.
15. `openapi.json` and the TypeScript client match the API (block `level`, the history route), and the README, config banner and CHANGELOG describe the changes.

## Design

- `Tarmac::delete(DocumentModel|string $document): bool` in `src/Tarmac.php`: a string is looked up by uuid (`false` when missing); a model goes to `DeleteDocumentAction::execute()`. Facade `@method static bool delete(DocumentModel|string $document)`.
- `ParsedBlock` gains `?int $level = null` (last constructor argument), clamped to 1-6 else null. `LandingAiBlocks` reads `^(#{1,6})\s+` off a title or heading chunk's text, sets the level and strips the marks.
- Migration `2026_01_01_000002_add_level_to_tarmac_blocks_table.php`: `unsignedTinyInteger('level')->nullable()->after('type')` on `Tables::name('blocks')`. `SettleParseAction` writes it. `BlockModel` casts it to integer and gains `toParsedBlock()`. `BlockResource` adds `level`.
- `MarkdownAssembler`: `heading()` uses the level; `pages(list<ParsedBlock>, int $pageCount): array<int, string>`. `ParseModel::pageMarkdown()` maps its blocks and calls it.
- Config `tarmac.keen.history.{routes,mcp}` (env `TARMAC_KEEN_HISTORY_ROUTES` / `TARMAC_KEEN_HISTORY_MCP`, `filter_var` boolean, default true), documented in the Audit banner.
- `TarmacServiceProvider::boot()`: `$this->loadApiRoutesFrom(fn () => Keen::historyRoutes('tarmac'))`. `TarmacServer::createContext()`: `$this->tools = [...self::TOOLS, ...Keen::historyTools('tarmac')]; return parent::createContext();`.
- `tests/TestCase.php` `setUp()`: `Http::preventStrayRequests()`.

## Out of scope

- Almanac switching its purge to `Tarmac::delete()` (an Almanac spec).
- Heading levels from Textract, Data Automation or the vision parser (no depth to read; see shape D4).
- Cortex offering context-only tools (Cortex/Keystone; see shape D10).

## Risks and open questions

- Keen 4.0 is unreleased and Cortex 3.2 / Impex 3.0 require `keen ^3.0`: the committed `composer.json` cannot resolve until they are released; locally it runs through the aliased link (shape D12).
- Stripping LandingAI's heading marks changes block text from the landingai spec's D7; a consumer reading marks must read `level` instead (the requester's chunker reads both).
