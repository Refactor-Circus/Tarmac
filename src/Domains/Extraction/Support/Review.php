<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Support;

/**
 * An extraction after review: the values shaped as the schema, and each
 * field with what backs it.
 */
final readonly class Review
{
    /**
     * @param  array<string, mixed>  $result
     * @param  list<array{path: string, value: string|int|float|bool|null, blocks: list<array{reference: string, page: int, box: array{left: float, top: float, width: float, height: float}|null}>, grounding: string|null, confidence: float|null, needs_review: bool, reasons: list<string>}>  $fields
     */
    public function __construct(
        public array $result,
        public array $fields,
        public bool $needsReview,
    ) {}
}
