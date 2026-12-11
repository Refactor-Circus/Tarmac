<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Support;

/**
 * What an analyzer worked out.
 */
final readonly class AnalysisResult
{
    /**
     * @param  array<string, mixed>  $result
     * @param  bool  $needsReview  Whether part of the answer could not be tied to the parse.
     * @param  array<string, int>  $usage  What the analysis cost, such as tokens.
     */
    public function __construct(
        public array $result,
        public bool $needsReview = false,
        public array $usage = [],
    ) {}
}
