---
name: tarmac-development
description: >
  Configure and apply the Tarmac package in Laravel applications.
license: MIT
metadata:
  author: Jay Fletcher
---

# Tarmac

Use this skill when a Laravel application needs to integrate the Tarmac package.

## Primary Goal

- apply the `refactor-circus/tarmac` package's public API in the smallest correct way

## Workflow

### 1. Inspect the Laravel app context

- confirm the app is a Laravel project with `refactor-circus/tarmac` installed, its migrations and those of Keen, Impex and Cortex published (`vendor:publish --tag=keen-migrations`, `impex-migrations`, `cortex-migrations`, `tarmac-migrations`) and run
- check `config/tarmac.php`: the documents disk (private; s3 when the `textract` parser reads PDFs), the default parser (`landing-ai` needs `LANDINGAI_API_KEY`; long documents need `tarmac.limits.poll_attempts` raised), and `tarmac.models` (a provider of `config/ai.php` and one of its models)
- check that Impex's sweep (`impex:tick`) is on the schedule; a parse that polls its parser needs it

### 2. Apply the package's public API

```php
use RefactorCircus\Tarmac\Facades\Tarmac;

$document = Tarmac::store('invoice.pdf', file_get_contents($path), $user);
// or a file already on one of the app's disks, without copying it (kept when the document is deleted):
$document = Tarmac::adopt('s3', 'catalogs/locks-2027.pdf', 'Locks 2027.pdf');
$extraction = Tarmac::process($document, $schema);          // parse, then extract
// or, separately:
$parse = Tarmac::parse($document, 'textract');
$extraction = Tarmac::extract($parse, $schema, 'The total is the amount due.');

$pages = $parse->refresh()->pageMarkdown();                 // [1 => '# Invoice 1234 ...', 2 => '...']
Tarmac::delete($document);                                 // or its uuid; false when there is none
```

- Both answer at once with a pending record; the work is an Impex run. Read the result after `ParseSettledActionEvent` / `ExtractionSettledActionEvent`, or poll the record's `status`.
- `$extraction->result` holds the values shaped as the schema; `$extraction->fields` holds, per field, the blocks it cites (page and box), its confidence and why it `needs_review`.
- A schema is an object of `string`, `number`, `integer` and `boolean` properties, nested objects, and arrays of either. Give each property a `description`; list what must be found under `required`.
- For a file of several documents, `Tarmac::split($parse, $types)` gives page ranges (`result['segments']`); extract each with `firstPage` and `lastPage`. `Tarmac::suggestSchema($parse)` proposes a schema; `Tarmac::outline($parse)` gives a table of contents.
- Delete documents with `Tarmac::delete($document)` (the model or its uuid), never the internal `DeleteDocumentAction`. It removes the parses and extractions with it; an adopted document's file stays on its disk.
- A title or heading block may carry a `level` (1-6) when its parser knows it (LandingAI does); `$parse->pageMarkdown()` gives each page's Markdown by page number.
- Send what `needs_review` to a person. Never treat a value with `reasons` as verified.

### 3. Test without a model

```php
$parser = Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
$extractor = Tarmac::fakeExtractor([new ExtractedField('total', 90.0, ['p1-b2'])]);
```

Set `tarmac.flows.sync` to true in tests so runs finish inside the call.

## Rules, References, and Templates

Read before executing:

- the package README, for the parsers, the review reasons, the API routes and the MCP tools

## Examples

- extract invoice numbers, totals and line items from supplier invoices, and queue the fields that need review
- parse a manufacturer's price sheet with `textract` and read its table rows into a schema with an array of objects

## Anti-patterns

- do not read a document's file, or write parses, blocks or extractions, around Tarmac's actions
- do not ask the model for its confidence; use the `confidence` and `reasons` Tarmac gives each field
- do not put the documents disk on a public disk
- do not retry a failed parse or extraction in a loop; read its `failure` first
