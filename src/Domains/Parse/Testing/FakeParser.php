<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Testing;

use Closure;
use PHPUnit\Framework\Assert;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;

/**
 * Stands in for a parser in a host's tests: answers every document with the
 * scripted blocks, calling no model and no OCR service.
 *
 *     $parser = Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
 *     Tarmac::parse($document);
 *     $parser->assertParsed(fn (DocumentModel $document) => $document->name === 'invoice.pdf');
 */
final class FakeParser implements Parser
{
    /**
     * @var list<DocumentModel>
     */
    private array $parsed = [];

    private int $asked = 0;

    /**
     * @param  ParsedDocument|(Closure(DocumentModel): ParsedDocument)  $result  What every document parses to, or a callback given the document.
     * @param  int  $polls  How many times the parser says "not yet" before it answers, as one working in the background does.
     */
    public function __construct(
        private readonly ParsedDocument|Closure $result,
        private readonly int $polls = 0,
    ) {}

    /**
     * A parsed one-page document from lines of text, each a measured block
     * read with full confidence, stacked down the page.
     *
     * @param  list<string>  $lines
     */
    public static function document(array $lines): ParsedDocument
    {
        $blocks = [];
        $height = 1 / max(1, count($lines));

        foreach ($lines as $index => $line) {
            $blocks[] = new ParsedBlock(1, BlockType::Text, $line, new Box(0.1, round($index * $height, 6), 0.8, round($height, 6)), Grounding::Measured, 1.0);
        }

        return new ParsedDocument(1, $blocks);
    }

    public function begin(DocumentModel $document): ParsedDocument|PendingParse
    {
        $this->parsed[] = $document;
        $this->asked = 0;

        return $this->polls > 0 ? new PendingParse('fake-'.$document->uuid) : $this->answer($document);
    }

    public function poll(DocumentModel $document, string $handle): ?ParsedDocument
    {
        return ++$this->asked < $this->polls ? null : $this->answer($document);
    }

    /**
     * @param  (Closure(DocumentModel): bool)|null  $callback
     */
    public function assertParsed(?Closure $callback = null): void
    {
        $matching = array_filter($this->parsed, fn (DocumentModel $document): bool => $callback === null || $callback($document));

        Assert::assertNotEmpty($matching, 'No matching document was parsed.');
    }

    public function assertNothingParsed(): void
    {
        Assert::assertSame([], $this->parsed, 'Documents were parsed.');
    }

    private function answer(DocumentModel $document): ParsedDocument
    {
        return $this->result instanceof Closure ? ($this->result)($document) : $this->result;
    }
}
