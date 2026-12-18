# Tasks: Delete API and Keen 4

## Group 1: Keen 4 opt-in history and the test base
depends on: none
files: composer.json, config/tarmac.php, src/TarmacServiceProvider.php, src/Mcp/TarmacServer.php, tests/TestCase.php, tests/Feature/HistoryTest.php, tests/Feature/SurfacesTest.php
criteria: 10, 11, 12, 13, 14

- [x] 1.1 Write tests: history route and tool on by default, each off with its flag (strict), tool off with auditing off, Cortex no longer lists the history tool, a stray HTTP request fails a test
- [x] 1.2 Require keen ^4.0; add `tarmac.keen.history.{routes,mcp}`; `Keen::historyRoutes('tarmac')` in the API group; `Keen::historyTools('tarmac')` in `createContext()`; `Http::preventStrayRequests()` in the test base
- [x] 1.3 Run composer test:unit; all green

## Group 2: Tarmac::delete()
depends on: none
files: src/Tarmac.php, src/Facades/Tarmac.php, tests/Feature/Document/DeleteDocumentTest.php
criteria: 1, 2, 3, 4, 5

- [x] 2.1 Write tests: delete by model and by uuid with everything under it, unknown uuid answers false, adopted file kept and uploaded file removed, event pair dispatched
- [x] 2.2 Implement `Tarmac::delete()` and its facade line
- [x] 2.3 Run composer test:unit; all green

## Group 3: Heading levels and page Markdown
depends on: none
files: database/migrations/2026_01_01_000002_add_level_to_tarmac_blocks_table.php, src/Domains/Parse/Enums/BlockType.php, src/Domains/Parse/Support/ParsedBlock.php, src/Domains/Parse/Services/LandingAiBlocks.php, src/Domains/Parse/Services/MarkdownAssembler.php, src/Domains/Parse/Actions/SettleParseAction.php, src/Domains/Parse/Models/BlockModel.php, src/Domains/Parse/Models/ParseModel.php, src/Domains/Parse/Resources/BlockResource.php, tests/Feature/Parse/LandingAiTest.php, tests/Feature/Parse/ParseTest.php
criteria: 6, 7, 8, 9

- [x] 3.1 Write tests: LandingAI heading level and stripped marks, level stored and shown by the resource, Markdown headings by level, `pageMarkdown()` per page with empty pages and furniture left out
- [x] 3.2 Implement the level column, `ParsedBlock::$level`, the LandingAI mapping, `MarkdownAssembler` levels and `pages()`, `BlockModel::toParsedBlock()`, `ParseModel::pageMarkdown()`, `BlockResource` `level`
- [x] 3.3 Run composer test:unit; all green

## Group 4: Docs, OpenAPI and client
depends on: 1, 2, 3
files: README.md, CHANGELOG.md, AGENTS.md, resources/boost/skills/tarmac-development/SKILL.md, openapi.json, client/, atrium/test/tarmac.ts, dist/atrium/
criteria: 5, 13, 15

- [x] 4.1 Update the Atrium test fixture for the new block `level` (the OpenAPI test needed no change)
- [x] 4.2 Run `composer client:generate`; document `Tarmac::delete()`, heading levels, `pageMarkdown()`, the history flags and Keen 4 in README, the Boost skill and CHANGELOG
- [x] 4.3 Run composer test:unit; all green
