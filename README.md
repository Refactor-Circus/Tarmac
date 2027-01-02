<div align="center">
    <h1>Tarmac</h1>
</div>

Agentic document extraction for the Refactor Circus suite. Tarmac turns PDFs and images into data you can check:

- **Parse** reads a document into blocks (text, tables, figures), each with its page and the box it sits in, and the whole as Markdown.
- **Extract** reads the fields of a JSON Schema from a parse. Every value cites the blocks it was read from, and is marked `needs_review` when the document does not back it.
- **Split** says which type of document each page is and where one document ends and the next begins. **Outline** gives a parse's table of contents. **Suggest schema** proposes the schema to extract with.

Each parse, extraction and analysis is an [Impex](https://github.com/Refactor-Circus/Impex) run. The models that read and extract are [Cortex](https://github.com/Refactor-Circus/Cortex) agents, on any provider of the Laravel AI SDK, Amazon Bedrock included. It is served as a JSON API and as MCP tools, with no screens of its own.

## Installation

```bash
composer require refactor-circus/tarmac
php artisan vendor:publish --tag=tarmac-config
php artisan vendor:publish --tag=keen-migrations
php artisan vendor:publish --tag=impex-migrations
php artisan vendor:publish --tag=cortex-migrations
php artisan vendor:publish --tag=tarmac-migrations
php artisan migrate
```

Neither Tarmac nor the Keen, Impex and Cortex it stands on loads its migrations itself: publish each into your app, as above, and `migrate` runs them with your own. Skip a tag whose migrations your app has already published.

Tarmac requires Keystone, Keen, Impex and Cortex, and installs them with itself. The API signs in with Passport by default (`tarmac.routes.middleware` is `['api', 'auth:api']`); see Impex's README for the one-time Passport install. Impex needs its sweep on the schedule (`impex:tick`, every minute), which it registers itself unless `impex.timers.enabled` is off: a parse that polls its parser sleeps between asks, and the sweep is what wakes it.

Point Tarmac at a private disk and choose the models:

```dotenv
TARMAC_DISK=s3
TARMAC_PARSER=vision
TARMAC_PARSER_PROVIDER=bedrock
TARMAC_PARSER_MODEL=global.anthropic.claude-sonnet-5-5
TARMAC_EXTRACTOR_PROVIDER=bedrock
TARMAC_EXTRACTOR_MODEL=global.anthropic.claude-sonnet-5-5
TARMAC_ANALYZER_PROVIDER=bedrock
TARMAC_ANALYZER_MODEL=global.anthropic.claude-haiku-5-5
```

The provider is one of `config/ai.php`. Left unset, the AI SDK's default provider and its default model are used.

## Using it

```php
use RefactorCircus\Tarmac\Facades\Tarmac;

$document = Tarmac::store('invoice.pdf', file_get_contents($path));

$extraction = Tarmac::process($document, [
    'type' => 'object',
    'required' => ['invoice_number', 'total'],
    'properties' => [
        'invoice_number' => ['type' => 'string', 'description' => 'The invoice number.'],
        'total' => ['type' => 'number', 'description' => 'The amount due.'],
        'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
            'sku' => ['type' => 'string'],
            'quantity' => ['type' => 'integer'],
        ]]],
    ],
]);
```

`process()` answers at once with a pending extraction; nothing runs inline. Once its runs finish:

```php
$extraction->refresh();

$extraction->status;        // ExtractionStatus::Completed
$extraction->result;        // ['invoice_number' => '1234', 'total' => 1250, 'lines' => [['sku' => 'L9080', 'quantity' => 2]]]
$extraction->needs_review;  // true when any field does
$extraction->fields;        // one entry per field:
// [
//     'path' => 'total',
//     'value' => 1250,
//     'blocks' => [['reference' => 'p1-b3', 'page' => 1, 'box' => ['left' => 0.6, 'top' => 0.6, 'width' => 0.3, 'height' => 0.04]]],
//     'grounding' => 'measured',
//     'confidence' => 0.55,
//     'needs_review' => true,
//     'reasons' => ['low_confidence'],
// ]
```

A file the app already keeps on one of its disks can be registered without copying it: `Tarmac::adopt('s3', 'catalogs/locks-2027.pdf', 'Locks 2027.pdf')`. Its size and SHA-256 are read as a stream, its type from its bytes (a fourth argument names the type only for a format those bytes do not reveal), and `documents.max_bytes` and `documents.mimes` apply as to an upload. The file stays the app's: deleting the document leaves it in place. Adoption has no route or tool, since it reads any path on any disk; only the app's own code can ask for it. Hosts upgrading need the new migration (`2026_01_01_000001_add_adopted_to_tarmac_documents_table.php`).

`Tarmac::delete($document)` deletes a document, given as the model or its uuid, with everything parsed and extracted from it, and answers `true`; for a uuid no document has it answers `false`, so deleting twice is safe. An uploaded document's file goes with it, an adopted one's stays where it is. It announces the deletion as the API's `DELETE` does (`DocumentDeletingActionEvent`, `DocumentDeletedActionEvent`), and checks no policy: it is the app's own code. Use it rather than the internal `DeleteDocumentAction`.

The two steps are also separate: `Tarmac::parse($document, 'textract')` and `Tarmac::extract($parse, $schema, 'The total is the amount due.')`. An extraction may be asked for while its parse is still running; it waits for the parse, and fails with it.

To be told when one finishes, listen for `ParseSettledActionEvent` and `ExtractionSettledActionEvent`; each also fires when its record starts running, so check `$event->parse->status->settled()`. For tests and small apps, `TARMAC_FLOWS_SYNC=true` runs them inside the asking call.

## Parsers

A parser reads a document into blocks. `tarmac.parser` names the default; a request may name another.

| Parser | Reads with | Boxes | Confidence | Needs |
| --- | --- | --- | --- | --- |
| `vision` | The model of `tarmac.models.parser`, through the `tarmac-parser` Cortex agent | The model's estimate (`grounding: estimated`) | None | A model that reads PDFs and images |
| `textract` | Amazon Textract (layout and tables) | Measured (`grounding: measured`) | Per block | `aws/aws-sdk-php`; an s3 documents disk for PDFs |
| `data-automation` | Amazon Bedrock Data Automation (a project's standard output) | Measured | None | `aws/aws-sdk-php`; an s3 documents disk; `tarmac.data_automation` |
| `landing-ai` | LandingAI Agentic Document Extraction, ADE Parse (DPT-2 by default) | Measured | Per block, for most types | `LANDINGAI_API_KEY`; `tarmac.landing_ai` |

The vision parser reads a PDF a few pages at a call (`tarmac.vision.pages_per_call`), sending the whole file each time, so a long document does not run into the model's output limit; it costs input tokens for the file on every call, and a document past `pages_per_call` x `max_calls` pages fails with a message. Data Automation writes its result under `tarmac.data_automation.output_path` on the documents disk, where Tarmac reads it; its project needs standard output for documents on, with bounding boxes and element granularity. Textract analyses an image at once and a PDF in the background from S3; its parse polls every `tarmac.limits.poll_seconds` for up to `poll_attempts` asks.

The LandingAI parser calls LandingAI's ADE Parse API with Laravel's HTTP client (no SDK). In `tarmac.landing_ai.mode` `auto`, the default, a document within `sync_max_bytes` (10 MB) is parsed at once (`POST /v1/ade/parse`); a larger one, or one LandingAI refuses as over what it parses at once (100 pages), becomes an ADE parse job (`POST /v1/ade/parse/jobs`, up to 1 GB or 6,000 pages), which the parse's run polls (`GET /v1/ade/parse/jobs/{job_id}`) every `tarmac.limits.poll_seconds` for up to `poll_attempts` asks: raise those for long documents, since a job of hundreds of pages can take longer than the default 15 minutes. The run sleeps between asks and, after a restart, carries on with the same job rather than paying for a second one; LandingAI offers no callback for parse jobs, so there is no webhook. A result over 1 MB is fetched from the `output_url` LandingAI gives. `sync` and `async` modes force one way. Each chunk becomes a block: its page (1-based), its box, its type (`chunkTitle` a heading, marginalia a header or footer, logos, cards, signatures and codes figures), its confidence, and its Markdown without LandingAI's anchors, with HTML tables turned into Markdown tables. A heading's Markdown marks become its `level` (`## Terms` is a heading of level 2 with the text `Terms`). Pages LandingAI could not read are counted in the parse's `usage.failed_pages`. Only a 429 or 503 is tried again; the EU endpoint is `TARMAC_LANDING_AI_URL=https://api.va.eu-west-1.landing.ai`.

A title or heading block carries a `level` (1 to 6) when its parser knows it: LandingAI's do, from their Markdown marks; Textract, Data Automation and the vision parser tell a title from a heading but not its depth, so theirs is `null`. The parse's Markdown writes a heading as that many `#` (a title without a level `#`, a heading `##`). `$parse->pageMarkdown()` gives the same Markdown a page at a time, keyed by page number from 1, for every page of the parse (an empty string for a page with nothing but running headers and footers); a parse without blocks gives `[]`. Hosts upgrading need the new migration (`2026_01_01_000002_add_level_to_tarmac_blocks_table.php`).

Add your own by implementing `Domains\Parse\Contracts\Parser`:

```php
Tarmac::parsers()->extend('abbyy', fn () => new AbbyyParser);
```

`begin()` returns a `ParsedDocument`, or a `PendingParse` with a handle that `poll()` is then asked with.

## How a value is checked

The extractor agent is shown the schema's fields and the parse's blocks, each under its reference (`[p1-b3]`), and answers with values that cite blocks. Tarmac then checks every answer against the parse, without asking a model:

| Reason | Meaning |
| --- | --- |
| `no_source` | The field has a value and cites no block. |
| `unknown_block` | It cites a block the parse does not have. |
| `not_found_in_source` | The value is not in the text of the blocks it cites. A number matches however it is printed (`1250` is `$1,250.00`). |
| `low_confidence` | A cited block was read with less than `tarmac.review.min_confidence` (parsers that measure it). |
| `missing_required` | The schema requires the field and the document gave no value. |
| `type_mismatch` | The value is not of the field's type, or not one of its `enum`. |

A field's `confidence` is that of its least certain cited block. It is never the model's opinion of its own answer.

A schema is an object of properties, each a `string`, `number`, `integer` or `boolean` (optionally one of an `enum`), a nested object, or an array of either, with `required` lists and `description`s. `tarmac.limits` caps its fields and depth, and the text of a parse an extraction hands to the model (`model_bytes`); a larger parse fails the extraction with a message rather than being cut short.

## Splitting, outlining, proposing a schema

Three analyses work on a whole parse. Each answers at once with a pending analysis, waits for its parse like an extraction does, and is read from `$analysis->result`.

```php
$split = Tarmac::split($parse, [
    ['name' => 'invoice'],
    ['name' => 'packing_slip', 'description' => 'Lists what was shipped, with no prices.'],
]);
// result: ['pages' => [['page' => 1, 'type' => 'invoice', 'starts_document' => true], ...],
//          'segments' => [['type' => 'invoice', 'first_page' => 1, 'last_page' => 2, 'page_count' => 2], ...]]

foreach ($split->result['segments'] as $segment) {
    Tarmac::extract($parse, $schemas[$segment['type']], firstPage: $segment['first_page'], lastPage: $segment['last_page']);
}

$outline = Tarmac::outline($parse);
// result: ['sections' => [['title' => 'Installation', 'level' => 1, 'block' => 'p1-b3', 'page' => 1, 'children' => [...]], ...]]

$proposed = Tarmac::suggestSchema($parse, 'Accounts payable needs the totals and the line items.');
Tarmac::extract($parse, $proposed->result['schema']);
```

`result.pages` is LandingAI's Classify and `result.segments` its Split. The agents answer per page and per heading; the segments and the nesting are built in code, so segments always cover every page once. An analysis is marked `needs_review` when a page got no type it was offered, or a section cited no block. A proposed schema is accepted only when an extraction takes it; otherwise the analysis fails and says why. An extraction of some pages sees only their blocks.

## HTTP API

Behind `tarmac.routes.middleware`, under `api/tarmac`:

| Route | Does |
| --- | --- |
| `GET documents` | List the documents you may read. |
| `POST documents` | Upload one: JSON with `name` and `content` (base64), or a multipart `file`. |
| `GET documents/{document}` | Show one. |
| `DELETE documents/{document}` | Delete it, its file, and everything read from it. |
| `GET documents/{document}/parses` | List its parses. |
| `POST documents/{document}/parses` | Parse it (`parser` optional). Answers `202` with a pending parse. |
| `GET parses/{parse}` | Show a parse, with its Markdown and blocks. |
| `GET parses/{parse}/extractions` | List the extractions made from it. |
| `POST parses/{parse}/extractions` | Extract `schema` (`instructions`, `first_page`, `last_page` optional). Answers `202`. |
| `GET extractions/{extraction}` | Show an extraction. |
| `GET parses/{parse}/analyses` | List its analyses (`kind` optional). |
| `POST parses/{parse}/splits` | Split it into `types`. Answers `202`. |
| `POST parses/{parse}/outlines` | Outline it. Answers `202`. |
| `POST parses/{parse}/schemas` | Propose a schema (`instructions` optional). Answers `202`. |
| `GET analyses/{analysis}` | Show an analysis. |
| `GET history` | Tarmac's audit history, served through Keen while `tarmac.keen.history.routes` is on (the default). |

Lists are cursor paginated (`per_page`, `cursor`). Records are addressed by uuid.

The API is described by `openapi.json`, and `client/` is `@refactor-circus/tarmac-client`, a typed fetch client generated from it (`createTarmacClient({ baseUrl })`). Both are generated: after changing a route, a rule or a resource, run `composer client:generate` and commit them.

## MCP

`TarmacServer` offers the same operations as tools (`store-document-tool`, `parse-document-tool`, `show-parse-tool`, `extract-fields-tool`, `show-extraction-tool`, `split-parse-tool`, `outline-parse-tool`, `suggest-schema-tool`, `show-analysis-tool` and the lists), over HTTP at `mcp/tarmac` and, while `APP_ENV` is `local`, over stdio as `php artisan mcp:start tarmac`. Cortex offers them to its agents as `tarmac__{tool}`. While `tarmac.keen.history.mcp` is on (the default) and Tarmac audits, the server also offers Keen's `list-tarmac-history-tool`; it is not one of the declared tools, so Cortex does not offer it.

## UI: Atrium (optional)

Tarmac ships its Atrium front-end module, JavaScript only: Atrium discovers the built `dist/atrium/` through `extra.atrium` in `composer.json` and adds a Documents entry to its navigation. Its screens:

- **Documents**: upload a PDF or an image, and the documents you may read.
- **A document**: its parses, and the control that starts one.
- **A parse**: its blocks page by page beside a map of where each sits (boxes are fractions of the page, so the map is drawn without the page's image, at letter proportions), the form that extracts a schema's fields, and the analyses of the parse. A proposed schema fills the form.
- **An extraction**: each field with its value, the blocks it cites, its confidence and why it needs review, then the values shaped as the schema.

The sources are in `atrium/`. After changing them, or the client they import: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`, and commit `dist/atrium/`.

## Permissions

People read their own documents and what was parsed and extracted from them.

| Ability | Lets you | Built-in roles |
| --- | --- | --- |
| `tarmac.documents.process` | Upload documents, and parse and extract from your own. | admin, member |
| `tarmac.documents.view-any` | Read, process and delete other people's documents. | admin |
| `tarmac.audit.view` | Read Tarmac's whole history. | admin |

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoringFailedActionEvent;

Event::listen(function (DocumentStoringFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `tarmac.spotlight.events` are tracked for signed-in users. Set `TARMAC_SPOTLIGHT_ENABLED=false`, or turn off the `tarmac.spotlight` flag, to stop. Tarmac does not require Spotlight.

## Testing your app

```php
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;

$parser = Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
$extractor = Tarmac::fakeExtractor([new ExtractedField('total', 90.0, ['p1-b2'])]);

$extraction = Tarmac::process($document, $schema);

$parser->assertParsed();
$extractor->assertExtracted();
```

Neither calls a model. What the fake extractor answers is still checked against the parse. `Tarmac::fakeAnalyzer(AnalysisKind::Split, [...])` scripts an analysis. To script the agents themselves, use `ParserAgent::fake([...])`, `ExtractorAgent::fake([...])`, `SplitterAgent::fake([...])` and so on.

## Not built yet

- Splitting a file into separate stored documents: a split names page ranges, and an extraction reads one range.
- A split of a file too long to show the model in one call.
- In the Atrium module: the page's own image under the boxes, and correcting or approving a field that needs review.

## What is not verified

The suite scripts every model and stands in for Textract and Bedrock Data Automation with fake clients, and for LandingAI with faked HTTP responses: nothing here has been run against a live Bedrock model, a live Textract, a live Data Automation project or LandingAI's live API. `LandingAiBlocks` is written against LandingAI's published OpenAPI document (Gen1, DPT-2); the 422 it answers a document over its sync page limit with is recognised by its "must not exceed" text, as seen in production use elsewhere. `TextractBlocks` and `DataAutomationBlocks` are written against the shapes AWS documents; Data Automation's result files in particular (`job_metadata.json`, then each segment's standard output and its `elements`) should be checked against a real job before it is relied on.

## Features

Each of these can be turned on and off. With [Laravel Pennant](https://laravel.com/docs/pennant) installed the flag decides, for everyone or for one user, and the config switch is only its starting value: once Pennant has stored a flag, change the flag and not the config. Without Pennant the config switch decides.

| Flag | Config switch in `config/tarmac.php` | Default | What it covers |
|---|---|---|---|
| `tarmac.api` | `routes.enabled` | on | The JSON API |
| `tarmac.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `tarmac.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `tarmac.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `tarmac.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |
| `tarmac.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `tarmac.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

`Feature::for(null)->activate('tarmac.api')` sets a flag for everyone, and `Feature::for($user)->activate(...)` for one user. Pennant's own `database` store keeps what it has already given each user, so there also call `Feature::activateForEveryone('tarmac.api')`. With Pennant every route is registered and answers 404 while its flag is off. A flag says whether a feature exists; permissions still decide who may use it.

## Testing

```bash
composer test
```

Runs static analysis, the format check, type coverage and the Pest suite.

## License

MIT. See [LICENSE.md](LICENSE.md).
