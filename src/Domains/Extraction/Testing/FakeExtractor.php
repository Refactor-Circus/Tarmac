<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Testing;

use Closure;
use PHPUnit\Framework\Assert;
use RefactorCircus\Tarmac\Domains\Extraction\Contracts\Extractor;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedFields;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Stands in for the extractor in a host's tests: answers every extraction
 * with the scripted fields, calling no model. What it answers is still
 * checked against the parse, as a model's answer is.
 *
 *     $extractor = Tarmac::fakeExtractor([new ExtractedField('total', 90.0, ['p1-b2'])]);
 *     Tarmac::extract($parse, $schema);
 *     $extractor->assertExtracted(fn (ParseModel $parse, array $schema) => isset($schema['properties']['total']));
 */
final class FakeExtractor implements Extractor
{
    /**
     * @var list<array{parse: ParseModel, schema: array<array-key, mixed>}>
     */
    private array $extracted = [];

    /**
     * @param  list<ExtractedField>|(Closure(ParseModel, array<array-key, mixed>): list<ExtractedField>)  $fields  What every extraction reads, or a callback given the parse and the schema.
     */
    public function __construct(private readonly array|Closure $fields = []) {}

    public function extract(ParseModel $parse, array $schema, ?string $instructions = null): ExtractedFields
    {
        $this->extracted[] = ['parse' => $parse, 'schema' => $schema];

        return new ExtractedFields($this->fields instanceof Closure ? ($this->fields)($parse, $schema) : $this->fields);
    }

    /**
     * @param  (Closure(ParseModel, array<array-key, mixed>): bool)|null  $callback
     */
    public function assertExtracted(?Closure $callback = null): void
    {
        $matching = array_filter($this->extracted, fn (array $extraction): bool => $callback === null || $callback($extraction['parse'], $extraction['schema']));

        Assert::assertNotEmpty($matching, 'No matching extraction was run.');
    }

    public function assertNothingExtracted(): void
    {
        Assert::assertSame([], $this->extracted, 'Extractions were run.');
    }
}
