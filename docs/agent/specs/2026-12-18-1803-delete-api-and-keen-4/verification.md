# Verification: Delete API and Keen 4

Date: 2026-12-18 · Result: PASS

Installed against the local links in `composer.local.json` (gitignored): Keen `../Keen--2026-12-18-1750-history-is-opt-in-per-package` as 4.0.0 (aliased as 3.99.0 for Cortex 3.2 and Impex 3.0, which require `keen ^3.0`) and Keystone `../Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects` as 3.99.0. See shape D12.

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: delete by model or uuid, with what was read from it | pass | tests/Feature/Document/DeleteDocumentTest.php "deletes a document given as the model or its uuid, with everything read from it" (model, uuid) |
| Criterion 2: unknown uuid answers false, changes nothing | pass | tests/Feature/Document/DeleteDocumentTest.php "answers false for a uuid no document has, and changes nothing" |
| Criterion 3: uploaded file removed, adopted file kept | pass | DeleteDocumentTest "deletes a document given as ..." (uploaded file gone) and "leaves an adopted document's file on its disk" |
| Criterion 4: deletion event pair | pass | DeleteDocumentTest "announces the deletion before and after it" |
| Criterion 5: facade line and docs | pass | src/Facades/Tarmac.php `@method static bool delete(DocumentModel\|string $document)` matches src/Tarmac.php `delete()`; README "Using it", resources/boost/skills/tarmac-development/SKILL.md, CHANGELOG |
| Criterion 6: LandingAI heading level, marks stripped | pass | tests/Feature/Parse/LandingAiTest.php "turns LandingAI chunks into grounded blocks", "reads a heading's level from its Markdown marks, and leaves the marks out of its text" (5 cases) |
| Criterion 7: level stored and in the block resource | pass | tests/Feature/Parse/ParseTest.php "writes a heading with a level as that many marks" (stored levels and `GET parses/{parse}` `data.blocks[].level`); LandingAiTest "keeps the level a LandingAI heading had, and writes the parse's Markdown by it"; migration database/migrations/2026_01_01_000002_add_level_to_tarmac_blocks_table.php |
| Criterion 8: Markdown headings by level | pass | ParseTest "writes a heading with a level as that many marks", "writes the parse as Markdown, a page at a time, without running headers" |
| Criterion 9: `ParseModel::pageMarkdown()` | pass | ParseTest "gives each page's Markdown, for every page of the parse", "gives no page Markdown for a parse without blocks" |
| Criterion 10: history route served, guests refused, audit.view, authorization off | pass | tests/Feature/HistoryTest.php "serves the history route inside Tarmac's API group", "decides who reads its history, refusing a guest", "serves the whole history only with tarmac.audit.view", "lets every signed-in user read the history while authorization is off", "records what people do, and not a run's own bookkeeping"; tests/Feature/SurfacesTest.php "serves exactly these routes" |
| Criterion 11: no route unless the flag is boolean true | pass | HistoryTest "serves the history route only while tarmac.keen.history.routes is the boolean true" (false, 'true', 1) |
| Criterion 12: history tool by flag and auditing | pass | HistoryTest "offers Keen's history tool by default without declaring it", "offers the history tool only while tarmac.keen.history.mcp is the boolean true" (false, 'true', 1, null), "serves no history and offers no history tool with auditing off" |
| Criterion 13: keen ^4.0, no `redact()` | pass | composer.json `"refactor-circus/keen": "^4.0"`; `grep -rn "redact" src config` finds nothing |
| Criterion 14: stray HTTP fails a test | pass | tests/TestCase.php `Http::preventStrayRequests()` in `setUp()`; HistoryTest "fails a test that sends a request no fake answers" |
| Criterion 15: OpenAPI, client, docs current | pass | tests/Feature/OpenApiTest.php "commits the document a fresh export gives", "stamps the client with the document it was generated from"; tests/Feature/AtriumModuleTest.php "was built from the module sources as they are now"; README, config banner, CHANGELOG |
| Tasks | pass | every box in tasks.md ticked |
| Full gate | pass | `composer test` exit 0: PHPStan 0 errors, Pint passed, type coverage 100.0 %, Pest 288 passed (1235 assertions) |
| Standards drift | pass | `vendor/bin/ringside check`: check passed |
| Atrium module | pass | `pnpm install && pnpm typecheck && pnpm test && pnpm build` in atrium/ (18 tests); `dist/atrium/` committed |

## Failures

None.

## Tasks to reopen

None.

## Notes for the owner

- Self-approved by the build agent; every decision in shape.md is "decided during build, pending owner review".
- The committed `composer.json` cannot resolve from VCS until Keen 4.0 is tagged and Cortex and Impex allow `keen ^4.0`. The gitignored `composer.lock` was left at Keen 3.0.3 for that reason; the working lock is `composer.local.lock`.
- Cortex no longer lists `tarmac__list-tarmac-history-tool` (shape D10).
- Almanac's `PurgeDocumentAction` should switch to `Tarmac::delete($uuid)`: an Almanac spec.
