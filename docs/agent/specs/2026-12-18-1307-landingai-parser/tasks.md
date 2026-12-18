# Tasks: LandingAI parser

## Group 1: Store by path (adopt)
depends on: none
files: database/migrations/2026_01_01_000001_add_adopted_to_tarmac_documents_table.php, src/Domains/Document/Models/DocumentModel.php, src/Domains/Document/Data/AdoptDocumentData.php, src/Domains/Document/Actions/AdoptDocumentAction.php, src/Domains/Document/Actions/DeleteDocumentAction.php, src/Domains/Document/Events/DocumentAdoptingActionEvent.php, src/Domains/Document/Events/DocumentAdoptedActionEvent.php, src/Domains/Document/Services/DocumentStore.php, src/Tarmac.php, src/Facades/Tarmac.php, tests/Pest.php, tests/Feature/Document/AdoptDocumentTest.php
criteria: 8, 9, 10

- [x] 1.1 Write tests for adopting, its refusals and deleting an adopted document
- [x] 1.2 Migration, model cast, Data, action, events, DocumentStore stream/inspect, delete keeps adopted files
- [x] 1.3 `Tarmac::adopt()`, facade docblock, parity internal list
- [x] 1.4 Run composer test:unit; all green

## Group 2: LandingAI parser
depends on: 1
files: config/tarmac.php, src/Domains/Parse/Contracts/LandingAiClient.php, src/Domains/Parse/Services/HttpLandingAiClient.php, src/Domains/Parse/Services/LandingAiParser.php, src/Domains/Parse/Services/LandingAiBlocks.php, src/Domains/Parse/Exceptions/SyncLimitException.php, src/Domains/Parse/ParseServiceProvider.php, tests/Feature/Parse/LandingAiTest.php, tests/Fixtures/landing-ai/*.json
criteria: 1, 2, 3, 4, 5, 6, 7, 11

- [ ] 2.1 Write tests with Http::fake and OpenAPI-shaped fixtures: sync, job, output_url, failures, retries, block mapping, adopted document
- [ ] 2.2 Contract, HTTP adapter, blocks mapper, parser, exception, binding, config section
- [ ] 2.3 Run composer test:unit; all green

## Group 3: Docs and gate
depends on: 2
files: README.md, CHANGELOG.md, AGENTS.md
criteria: 12

- [ ] 3.1 README (parser, config, async flow, adopt), CHANGELOG (Added, migration note), AGENTS.md role line
- [ ] 3.2 Run composer test; all green
