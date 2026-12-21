<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Facades;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Facade;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Testing\FakeAnalyzer;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Testing\FakeExtractor;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Testing\FakeParser;

/**
 * @method static DocumentModel store(string $name, string $contents, ?Authenticatable $user = null)
 * @method static DocumentModel adopt(string $disk, string $path, string $name, ?string $mimeType = null, ?Authenticatable $user = null)
 * @method static bool delete(DocumentModel|string $document)
 * @method static ParseModel parse(DocumentModel $document, ?string $parser = null)
 * @method static ExtractionModel extract(ParseModel $parse, array<array-key, mixed> $schema, ?string $instructions = null, ?int $firstPage = null, ?int $lastPage = null)
 * @method static AnalysisModel split(ParseModel $parse, list<array{name: string, description?: string|null}> $types)
 * @method static AnalysisModel outline(ParseModel $parse)
 * @method static AnalysisModel suggestSchema(ParseModel $parse, ?string $instructions = null)
 * @method static FakeAnalyzer fakeAnalyzer(AnalysisKind $kind, array<string, mixed>|Closure $result = [])
 * @method static ExtractionModel process(DocumentModel $document, array<array-key, mixed> $schema, ?string $parser = null, ?string $instructions = null)
 * @method static Parsers parsers()
 * @method static FakeParser fakeParser(ParsedDocument|Closure|list<string> $parsed = ['Fake document.'], int $polls = 0)
 * @method static FakeExtractor fakeExtractor(list<ExtractedField>|Closure $fields = [])
 *
 * @see \RefactorCircus\Tarmac\Tarmac
 */
class Tarmac extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Tarmac\Tarmac::class;
    }
}
