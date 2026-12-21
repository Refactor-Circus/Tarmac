# Verification: LandingAI parser

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: `landing-ai` in `tarmac.parsers`, documented `landing_ai` section | pass | tests/Feature/Parse/LandingAiTest.php "ships the landing-ai parser and documents its settings"; config/tarmac.php LandingAI banner |
| Criterion 2: sync parse, one call, Bearer, multipart `document` + `model` | pass | LandingAiTest "parses a small document at once, with one call and no polling" |
| Criterion 3: block mapping (page, box, type, confidence, text, tables, usage) | pass | LandingAiTest "turns LandingAI chunks into grounded blocks", "records the pages LandingAI could not read, and keeps the rest" |
| Criterion 4: job by size, async mode, over-limit refusal (422 / 413) | pass | LandingAiTest "reads a large document as a parse job, polling until it completes", "reads every document as a parse job in async mode", "turns to a parse job when LandingAI will not parse the document at once" (2 cases) |
| Criterion 5: poll states, `output_url` without key, failed / cancelled | pass | LandingAiTest "reads a large document as a parse job…" (processing, pending, completed), "reads a large job result from its output_url, without the API key", "fails the parse with what LandingAI says a job failed of" (2 cases) |
| Criterion 6: sync mode never starts a job | pass | LandingAiTest "fails a sync-mode parse LandingAI will not read at once, and never starts a job" |
| Criterion 7: missing key, wrapped errors, no key leak, 429/503 retries, no chunks | pass | LandingAiTest "fails the parse, naming the setting, when there is no API key", "fails the parse when LandingAI cannot be reached or refuses, without leaking the key" (4 cases), "tries a rate-limited call again, and gives up after the retries" (2 cases), "fails the parse when the response holds no chunks", "wraps what LandingAI refuses in a ParserException" |
| Criterion 8: `Tarmac::adopt()` without copying, streamed size/sha256, detected type, events | pass | tests/Feature/Document/AdoptDocumentTest.php "registers a file already on a disk without copying it", "announces the adoption before and after it", "reads what a file is from its bytes, and uses the given type only when they say nothing"; src/Facades/Tarmac.php `@method adopt` |
| Criterion 9: refusals as field-keyed ValidationException, no record | pass | AdoptDocumentTest "refuses what it cannot adopt, and records nothing" (4 cases) |
| Criterion 10: delete keeps adopted file, still deletes uploads | pass | AdoptDocumentTest "leaves an adopted file in place when its document is deleted, and still deletes an uploaded one" |
| Criterion 11: adopted document parses with `landing-ai` | pass | LandingAiTest "reads a document it was given by path like an uploaded one" |
| Criterion 12: gate, parity internal list, docs, migration announced | pass | tests/ArchTest.php "every action is reachable from the HTTP API and MCP" (tests/Pest.php internal list); README.md, CHANGELOG.md, AGENTS.md, resources/boost/skills/tarmac-development/SKILL.md |
| Tasks | pass | every box in tasks.md ticked |
| Full gate | pass | `composer test` exit 0: PHPStan 0 errors, Pint passed, type coverage 100%, Pest 265 passed (1148 assertions) |
| Standards drift | pass | `vendor/bin/ringside check`: check passed |

## Failures

None.

## Notes

- Groups were implemented by the build agent directly rather than through `ring-master-implementer` subagents; tests were run after each group.
- One standards deviation recorded in docs/agent/standards-feedback.md (`DB::transaction()`, as every Tarmac action).
- Decisions D1-D10 (shape.md) were decided during build and are pending owner review.
