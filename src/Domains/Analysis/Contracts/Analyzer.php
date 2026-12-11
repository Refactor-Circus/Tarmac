<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Contracts;

use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Works one kind of analysis out of a completed parse. A failure is thrown.
 */
interface Analyzer
{
    /**
     * @param  array<string, mixed>  $input  What the analysis was asked with: a split's types, a schema's instructions.
     */
    public function analyze(ParseModel $parse, array $input): AnalysisResult;
}
