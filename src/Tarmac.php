<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\OutlineParseAction;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SplitParseAction;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SuggestSchemaAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SplitParseData;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SuggestSchemaData;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Services\Analyzers;
use RefactorCircus\Tarmac\Domains\Analysis\Testing\FakeAnalyzer;
use RefactorCircus\Tarmac\Domains\Document\Actions\AdoptDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\StoreDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Data\AdoptDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ExtractFieldsAction;
use RefactorCircus\Tarmac\Domains\Extraction\Contracts\Extractor;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ExtractFieldsData;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Testing\FakeExtractor;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ParseDocumentAction;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Testing\FakeParser;

/**
 * Tarmac's entry point for application code.
 */
class Tarmac
{
    /**
     * Store a document from its bytes, as the given user or the signed-in
     * one. Input is checked as the API's is.
     *
     *     $document = Tarmac::store('invoice.pdf', file_get_contents($path));
     */
    public function store(string $name, string $contents, ?Authenticatable $user = null): DocumentModel
    {
        /** @var DocumentModel $document */
        $document = app(StoreDocumentAction::class)->execute(
            StoreDocumentData::from(['name' => $name, 'content' => base64_encode($contents)]),
            $user ?? app(Auth::class)->guard()->user(),
        );

        return $document;
    }

    /**
     * Register a file already on one of the app's disks as a document,
     * without copying it, as the given user or the signed-in one. It is
     * checked as an upload is (`documents.max_bytes`, `documents.mimes`),
     * and stays the app's: deleting the document leaves the file.
     *
     *     $document = Tarmac::adopt('s3', 'catalogs/locks-2027.pdf', 'Locks 2027.pdf');
     *
     * @param  string|null  $mimeType  Used only when the file's bytes do not say what it is.
     */
    public function adopt(string $disk, string $path, string $name, ?string $mimeType = null, ?Authenticatable $user = null): DocumentModel
    {
        /** @var DocumentModel $document */
        $document = app(AdoptDocumentAction::class)->execute(
            AdoptDocumentData::from(['disk' => $disk, 'path' => $path, 'name' => $name, 'mime_type' => $mimeType]),
            $user ?? app(Auth::class)->guard()->user(),
        );

        return $document;
    }

    /**
     * Delete a document, given as the model or its uuid, with everything
     * parsed and extracted from it. An uploaded document's file goes with
     * it; an adopted document's file is the app's and stays where it is.
     * False when no document has that uuid, so deleting twice is safe.
     *
     *     Tarmac::delete($document->uuid);
     */
    public function delete(DocumentModel|string $document): bool
    {
        $document = is_string($document) ? DocumentModel::query()->where('uuid', $document)->first() : $document;

        if ($document === null) {
            return false;
        }

        app(DeleteDocumentAction::class)->execute($document);

        return true;
    }

    /**
     * Ask for a document to be parsed. Answers at once with the pending
     * parse; its Impex run reads the document.
     *
     * @param  string|null  $parser  A key of `tarmac.parsers`; null uses `tarmac.parser`.
     */
    public function parse(DocumentModel $document, ?string $parser = null): ParseModel
    {
        /** @var ParseModel $parse */
        $parse = app(ParseDocumentAction::class)->execute($document, ParseDocumentData::from(['parser' => $parser]));

        return $parse->refresh();
    }

    /**
     * Ask for the fields of a JSON Schema to be extracted from a parse.
     * Answers at once with the pending extraction, which waits for the
     * parse when that is still running.
     *
     * @param  array<array-key, mixed>  $schema
     * @param  int|null  $firstPage  Read only from this page on: one document of a split file.
     * @param  int|null  $lastPage  Read only up to this page.
     */
    public function extract(ParseModel $parse, array $schema, ?string $instructions = null, ?int $firstPage = null, ?int $lastPage = null): ExtractionModel
    {
        /** @var ExtractionModel $extraction */
        $extraction = app(ExtractFieldsAction::class)->execute($parse, ExtractFieldsData::from([
            'schema' => $schema,
            'instructions' => $instructions,
            'first_page' => $firstPage,
            'last_page' => $lastPage,
        ]));

        return $extraction->refresh();
    }

    /**
     * Ask which type of document each page of a parse is, and where one
     * document ends and the next begins. Answers at once with the pending
     * analysis.
     *
     *     $split = Tarmac::split($parse, [['name' => 'invoice'], ['name' => 'packing_slip', 'description' => 'Lists what was shipped, with no prices.']]);
     *
     * @param  list<array{name: string, description?: string|null}>  $types
     */
    public function split(ParseModel $parse, array $types): AnalysisModel
    {
        /** @var AnalysisModel $analysis */
        $analysis = app(SplitParseAction::class)->execute($parse, SplitParseData::from(['types' => $types]));

        return $analysis->refresh();
    }

    /**
     * Ask for the outline of a parse: its sections, as a table of contents.
     */
    public function outline(ParseModel $parse): AnalysisModel
    {
        /** @var AnalysisModel $analysis */
        $analysis = app(OutlineParseAction::class)->execute($parse);

        return $analysis->refresh();
    }

    /**
     * Ask for a schema of the fields a parsed document holds; its
     * `result['schema']` can be handed to `extract()` as it is.
     */
    public function suggestSchema(ParseModel $parse, ?string $instructions = null): AnalysisModel
    {
        /** @var AnalysisModel $analysis */
        $analysis = app(SuggestSchemaAction::class)->execute($parse, SuggestSchemaData::from(['instructions' => $instructions]));

        return $analysis->refresh();
    }

    /**
     * Parse a document and extract from the parse, in one call.
     *
     *     $extraction = Tarmac::process($document, ['type' => 'object', 'properties' => [...]]);
     *
     * @param  array<array-key, mixed>  $schema
     */
    public function process(DocumentModel $document, array $schema, ?string $parser = null, ?string $instructions = null): ExtractionModel
    {
        return $this->extract($this->parse($document, $parser), $schema, $instructions);
    }

    /**
     * The parsers a document can be read with; add your own with `extend()`.
     */
    public function parsers(): Parsers
    {
        return app(Parsers::class);
    }

    /**
     * Read every document as the scripted one for the rest of the test,
     * calling no model and no OCR service.
     *
     * @param  ParsedDocument|(Closure(DocumentModel): ParsedDocument)|list<string>  $parsed  A parsed document, a callback given the document, or lines of text.
     * @param  int  $polls  How many times the parser says "not yet" first, as one working in the background does.
     */
    public function fakeParser(ParsedDocument|Closure|array $parsed = ['Fake document.'], int $polls = 0): FakeParser
    {
        $fake = new FakeParser(is_array($parsed) ? FakeParser::document($parsed) : $parsed, $polls);

        $this->parsers()->extend('fake', $fake);

        config()->set('tarmac.parser', 'fake');

        return $fake;
    }

    /**
     * Answer every analysis of one kind with the scripted result for the
     * rest of the test, calling no model.
     *
     * @param  array<string, mixed>|(Closure(ParseModel, array<string, mixed>): array<string, mixed>)  $result
     */
    public function fakeAnalyzer(AnalysisKind $kind, array|Closure $result = []): FakeAnalyzer
    {
        $fake = new FakeAnalyzer($result);

        app(Analyzers::class)->extend($kind, $fake);

        return $fake;
    }

    /**
     * Answer every extraction with the scripted fields for the rest of the
     * test, calling no model.
     *
     * @param  list<ExtractedField>|(Closure(ParseModel, array<array-key, mixed>): list<ExtractedField>)  $fields
     */
    public function fakeExtractor(array|Closure $fields = []): FakeExtractor
    {
        $fake = new FakeExtractor($fields);

        app()->instance(Extractor::class, $fake);

        return $fake;
    }
}
