<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Flows;

use RefactorCircus\Impex\Domains\Flow\Support\Flow;
use RefactorCircus\Tarmac\Domains\Analysis\Flows\Steps\RunAnalysis;

/**
 * One analysis, as an Impex run (`tarmac-analyze`). Its one step is tried
 * once: a retry would spend the model's tokens on the same parse again. A
 * run that fails marks its analysis failed (`FailAnalysis` listens for it).
 */
final class AnalyzeParseFlow extends Flow
{
    /**
     * @return array{analysis: string, status: string}
     */
    public function handle(string $analysis): array
    {
        $this->action(RunAnalysis::class, $analysis)->tries(1)->run();

        return ['analysis' => $analysis, 'status' => 'completed'];
    }
}
