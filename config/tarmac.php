<?php

declare(strict_types=1);

use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Policies\AnalysisPolicy;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentDeletedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoredActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Policies\DocumentPolicy;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Policies\ExtractionPolicy;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Policies\BlockPolicy;
use RefactorCircus\Tarmac\Domains\Parse\Policies\ParsePolicy;
use RefactorCircus\Tarmac\Domains\Parse\Services\DataAutomationParser;
use RefactorCircus\Tarmac\Domains\Parse\Services\LandingAiParser;
use RefactorCircus\Tarmac\Domains\Parse\Services\TextractParser;
use RefactorCircus\Tarmac\Domains\Parse\Services\VisionParser;

return [

    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    |
    | Where uploaded documents are kept, and what may be uploaded.
    |
    | disk:      A disk of config/filesystems.php; null uses the default disk.
    |            The textract parser reads PDFs from S3, so it needs an s3
    |            disk here.
    | path:      The folder on the disk; each document gets its own folder.
    | max_bytes: The largest document accepted.
    | mimes:     The file types accepted, by their detected content type.
    |
    | SECURITY: keep the disk private. Tarmac never serves a file itself, and
    | a public disk would hand every document to anyone with its URL.
    |
    */

    'documents' => [
        'disk' => env('TARMAC_DISK'),
        'path' => 'tarmac/documents',
        'max_bytes' => 20 * 1024 * 1024,
        'mimes' => ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Parsers
    |--------------------------------------------------------------------------
    |
    | A parser reads a document into blocks: its text, tables and figures,
    | each with the page and the box it sits in.
    |
    | parser:  The parser used when a request names none (TARMAC_PARSER).
    | parsers: Each parser by name. A class is resolved from the container;
    |          register one at runtime with Tarmac::parsers()->extend().
    |
    | vision:   Sends the document to the model in `models.parser`, through
    |           Cortex. Works with any model that reads PDFs and images. Its
    |           boxes are the model's own estimate (`grounding: estimated`)
    |           and it reports no confidence.
    | textract: Amazon Textract, which measures boxes and reports a confidence
    |           for each (`grounding: measured`). Needs aws/aws-sdk-php, and
    |           an s3 documents disk for PDFs.
    | data-automation: Amazon Bedrock Data Automation, a project's standard
    |           output for documents: measured boxes, no confidence. Needs
    |           aws/aws-sdk-php, an s3 documents disk, and the project below.
    | landing-ai: LandingAI's Agentic Document Extraction (DPT-2): measured
    |           boxes and a confidence for most blocks. Small documents are
    |           read at once, large ones as a LandingAI parse job the parse
    |           polls. Needs a LandingAI API key (see LandingAI below).
    |
    */

    'parser' => env('TARMAC_PARSER', 'vision'),

    'parsers' => [
        'vision' => VisionParser::class,
        'textract' => TextractParser::class,
        'data-automation' => DataAutomationParser::class,
        'landing-ai' => LandingAiParser::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Vision
    |--------------------------------------------------------------------------
    |
    | The vision parser reads a PDF a few pages at a call, sending the whole
    | file each time, so a long document does not run into the model's
    | output limit. An image is one call.
    |
    | pages_per_call: Pages transcribed per call. Fewer is safer for dense
    |                 pages and costs more input tokens over the document.
    | max_calls:      Calls one parse may make; a longer document fails
    |                 with a message. All of them run in one step of the
    |                 parse's run, so keep pages_per_call x max_calls within
    |                 what your queue's timeout allows.
    |
    */

    'vision' => [
        'pages_per_call' => 5,
        'max_calls' => 40,
    ],

    /*
    |--------------------------------------------------------------------------
    | Textract
    |--------------------------------------------------------------------------
    |
    | region:      The AWS region Textract is called in; null uses the
    |              SDK's default (AWS_DEFAULT_REGION).
    | credentials: null uses the SDK's default credential chain (an instance
    |              role, a Vapor role, AWS_ACCESS_KEY_ID). To name them here,
    |              give ['key' => ..., 'secret' => ..., 'token' => ...].
    | features:    What Textract analyses beside text. LAYOUT gives titles,
    |              headers, lists and reading order; TABLES gives cells.
    |
    */

    'textract' => [
        'region' => env('TARMAC_TEXTRACT_REGION'),
        'credentials' => null,
        'features' => ['LAYOUT', 'TABLES'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bedrock Data Automation
    |--------------------------------------------------------------------------
    |
    | project_arn: The Data Automation project to process documents with. Its
    |              standard output for documents must be on, with bounding
    |              boxes and element granularity, in JSON.
    | profile_arn: The Data Automation profile the calls are made under.
    | stage:       LIVE or DEVELOPMENT.
    | output_path: Where on the documents disk the service writes its
    |              result, which Tarmac then reads. Its role needs to write
    |              there; nothing cleans it up.
    | region / credentials: As for Textract above.
    |
    */

    'data_automation' => [
        'region' => env('TARMAC_DATA_AUTOMATION_REGION'),
        'credentials' => null,
        'project_arn' => env('TARMAC_DATA_AUTOMATION_PROJECT'),
        'profile_arn' => env('TARMAC_DATA_AUTOMATION_PROFILE'),
        'stage' => 'LIVE',
        'output_path' => 'tarmac/data-automation',
    ],

    /*
    |--------------------------------------------------------------------------
    | LandingAI
    |--------------------------------------------------------------------------
    |
    | The `landing-ai` parser: LandingAI's ADE Parse API, called with Laravel's
    | HTTP client. https://docs.landing.ai/ade/parse
    |
    | key:            Your LandingAI API key (LANDINGAI_API_KEY), sent as a
    |                 Bearer token. SECURITY: keep it in the environment, never
    |                 in this file. Without one every landing-ai parse fails.
    | url:            The API's base URL. The EU's is
    |                 https://api.va.eu-west-1.landing.ai.
    | model:          The parsing model (TARMAC_LANDING_AI_MODEL): dpt-2-latest,
    |                 or a dated snapshot to pin one.
    | mode:           auto: a document within sync_max_bytes is parsed at once,
    |                 a larger one, or one LandingAI refuses as over what it
    |                 parses at once (100 pages), becomes a parse job (up to
    |                 1 GB or 6,000 pages) that the parse polls, every
    |                 limits.poll_seconds, up to limits.poll_attempts times:
    |                 raise those for long documents.
    |                 sync: always at once; a refusal fails the parse.
    |                 async: always a parse job.
    | sync_max_bytes: The largest document auto mode parses at once.
    | timeout / connect_timeout: Seconds one call may take, or take to
    |                 connect. A parse at once runs inside one step of the
    |                 parse's run: keep timeout within your queue's.
    | retry:          A 429 (rate limited) or 503 is tried again `times` more
    |                 times, `sleep_ms` apart and doubling, or after the
    |                 Retry-After LandingAI sends. Any other failure fails the
    |                 parse at once.
    |
    | The document is uploaded to LandingAI, which keeps it as its terms and
    | your account's data retention setting say.
    |
    */

    'landing_ai' => [
        'key' => env('LANDINGAI_API_KEY'),
        'url' => env('TARMAC_LANDING_AI_URL', 'https://api.va.landing.ai'),
        'model' => env('TARMAC_LANDING_AI_MODEL', 'dpt-2-latest'),
        'mode' => 'auto',
        'sync_max_bytes' => 10 * 1024 * 1024,
        'timeout' => 300,
        'connect_timeout' => 10,
        'retry' => [
            'times' => 2,
            'sleep_ms' => 1500,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Which model reads a document (the vision parser), which extracts fields,
    | and which analyses a parse (splits, outlines, proposed schemas). Each is a provider of config/ai.php and one of its models; null
    | uses the AI SDK's default provider or that provider's default model.
    |
    |     'extractor' => ['provider' => 'bedrock', 'model' => 'global.anthropic.claude-sonnet-5-5'],
    |
    | timeout: Seconds one call to the model may take.
    |
    */

    'models' => [
        'parser' => [
            'provider' => env('TARMAC_PARSER_PROVIDER'),
            'model' => env('TARMAC_PARSER_MODEL'),
        ],
        'extractor' => [
            'provider' => env('TARMAC_EXTRACTOR_PROVIDER'),
            'model' => env('TARMAC_EXTRACTOR_MODEL'),
        ],
        'analyzer' => [
            'provider' => env('TARMAC_ANALYZER_PROVIDER'),
            'model' => env('TARMAC_ANALYZER_MODEL'),
        ],
        'timeout' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | model_bytes:   Bytes of a parse's blocks an extraction may hand to the
    |                model. A larger parse fails the extraction with a
    |                message rather than being cut short.
    | page_bytes:    Bytes of each page a split shows the model: the start
    |                of a page is enough to tell what it is.
    | schema_fields: Fields one extraction schema may define.
    | schema_depth:  How deep a schema may nest.
    | poll_seconds:  How long a parse waits between asking a parser that
    |                works in the background (textract on a PDF) for its
    |                result.
    | poll_attempts: How many times it asks before the parse fails.
    |
    */

    'limits' => [
        'model_bytes' => 400_000,
        'page_bytes' => 1500,
        'schema_fields' => 200,
        'schema_depth' => 4,
        'poll_seconds' => 10,
        'poll_attempts' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Review
    |--------------------------------------------------------------------------
    |
    | An extracted field is marked `needs_review` when nothing in the document
    | backs it: it cites no block, its value is not found in the blocks it
    | cites, a required field is missing, or a cited block was read with less
    | confidence than this.
    |
    | min_confidence: Between 0 and 1. Applies to parsers that measure
    |                 confidence (textract); a block without one is not
    |                 judged by it.
    |
    */

    'review' => [
        'min_confidence' => 0.8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Flows
    |--------------------------------------------------------------------------
    |
    | Each parse, extraction and analysis is an Impex run (`tarmac-parse`,
    | `tarmac-extract`, `tarmac-analyze`): queued, retried, and listed in Impex's ledger with
    | every step it took.
    |
    | connection / queue: Where the runs' jobs go; null uses Impex's own.
    | sync:               Run inside the asking request instead. For tests and
    |                     small apps; a parse can take a minute or more.
    |
    */

    'flows' => [
        'connection' => env('TARMAC_QUEUE_CONNECTION'),
        'queue' => env('TARMAC_QUEUE'),
        'sync' => filter_var(env('TARMAC_FLOWS_SYNC', false), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each record lives in. Change a name before the migrations run.
    |
    */

    'tables' => [
        'documents' => 'tarmac_documents',
        'parses' => 'tarmac_parses',
        'blocks' => 'tarmac_blocks',
        'extractions' => 'tarmac_extractions',
        'analyses' => 'tarmac_analyses',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | enabled:    Serve the JSON API (TARMAC_ROUTES_ENABLED).
    | prefix:     Where it is served.
    | middleware: Runs behind Passport's `auth:api` by default. To keep another
    |             guard, replace `auth:api`, but always keep an authentication
    |             middleware here: without one anyone who reaches the routes
    |             can upload documents and read what was extracted from them.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('TARMAC_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'api/tarmac',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | Tarmac's MCP server: every API operation as a tool, so an agent can hand
    | over a document and read back what it says.
    |
    | web:   Serve it over HTTP at `route`, behind `middleware`. On by default
    |        (TARMAC_MCP_WEB_ENABLED); always keep an authentication
    |        middleware here.
    | local: Serve it over stdio as `php artisan mcp:start tarmac`. On only
    |        while APP_ENV is `local` (TARMAC_MCP_LOCAL_ENABLED).
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('TARMAC_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/tarmac',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('TARMAC_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'tarmac',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | enabled: On (the default, TARMAC_AUTHORIZATION_ENABLED), the JSON API
    |          and the MCP tools act as the signed-in user and check the
    |          policies below. Off, every signed-in caller may read every
    |          document. This is a security setting: leave it on in
    |          production.
    |
    | People read their own documents and what was parsed and extracted from
    | them. The bundled policies ask the abilities in `abilities` of the role
    | store (Guardian), or of the Gate without one, which denies an ability
    | nobody defined.
    |
    | `policies` is the policy the Gate uses for each Tarmac model.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('TARMAC_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'abilities' => [
        'process' => 'tarmac.documents.process',
        'view_any_document' => 'tarmac.documents.view-any',
        'view_audit' => 'tarmac.audit.view',
    ],

    'policies' => [
        DocumentModel::class => DocumentPolicy::class,
        ParseModel::class => ParsePolicy::class,
        BlockModel::class => BlockPolicy::class,
        ExtractionModel::class => ExtractionPolicy::class,
        AnalysisModel::class => AnalysisPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit
    |--------------------------------------------------------------------------
    |
    | Tarmac keeps no history of its own. refactor-circus/keen, the suite's
    | audit log, is installed with it: Keen records what people do in Tarmac
    | (documents uploaded and deleted, parses and extractions asked for). A
    | run's own bookkeeping (each parse and extraction it settles) is not
    | audited; Impex's ledger holds it.
    |
    | enabled: On by default (TARMAC_AUDIT_ENABLED). Off, Keen records nothing
    |          of Tarmac's and the history tool is not offered.
    |
    | keen.history: Tarmac serves that history itself, through Keen. Read
    |          strictly: only the boolean true serves.
    |   routes: The `GET /api/tarmac/history` route (tarmac.history.index),
    |          behind the JSON API's middleware above
    |          (TARMAC_KEEN_HISTORY_ROUTES).
    |   mcp:   The `list-tarmac-history-tool` MCP tool, while auditing is on
    |          (TARMAC_KEEN_HISTORY_MCP).
    |          Both are on by default, as both are signed-in only. Guests are
    |          refused; the whole history needs the tarmac.audit.view
    |          ability, one record's history `view` on it. Keen's own
    |          KEEN_HISTORY_ENABLED switches every package's history off.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `tarmac.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('TARMAC_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'keen' => [
        'history' => [
            'routes' => filter_var(env('TARMAC_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('TARMAC_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (TARMAC_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `tarmac.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Tarmac's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('TARMAC_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            DocumentStoredActionEvent::class => 'Document Stored',
            DocumentAdoptedActionEvent::class => 'Document Adopted',
            DocumentDeletedActionEvent::class => 'Tarmac Document Deleted',
            ParseRequestedActionEvent::class => 'Parse Requested',
            ExtractionRequestedActionEvent::class => 'Extraction Requested',
            AnalysisRequestedActionEvent::class => 'Analysis Requested',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | Tarmac requires refactor-circus/cortex. The model that reads documents
    | the model that extracts fields and the models that analyse a parse are
    | Cortex concrete agents (`tarmac-parser`, `tarmac-extractor`,
    | `tarmac-splitter`, `tarmac-outliner`, `tarmac-schema-builder`): their prompts are versioned and
    | can be overridden in Cortex without a deploy. Cortex also pulls Tarmac's
    | MCP server and tools itself and offers them to its agents, each tool as
    | `tarmac__{tool}`; Tarmac calls nothing for that, and Cortex reads this
    | section.
    |
    | enabled: On by default (TARMAC_CORTEX_ENABLED). Off, Tarmac's tools are
    |          kept away from Cortex's agents and its own agents are not
    |          registered: they still run, with the prompts they declare in
    |          code.
    | server:  The server's name in Cortex.
    | tools:   Limits which tools are offered (null offers all).
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('TARMAC_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'tarmac',
        'tools' => null,
    ],

];
