<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Flows;

use RefactorCircus\Impex\Domains\Flow\Support\Flow;
use RefactorCircus\Tarmac\Domains\Extraction\Flows\Steps\RunExtraction;

/**
 * One extraction, as an Impex run (`tarmac-extract`). Its one step is
 * tried once: a retry would spend the model's tokens on the same parse
 * again. A run that fails marks its extraction failed (`FailExtraction`
 * listens for it).
 */
final class ExtractFieldsFlow extends Flow
{
    /**
     * @return array{extraction: string, status: string}
     */
    public function handle(string $extraction): array
    {
        $this->action(RunExtraction::class, $extraction)->tries(1)->run();

        return ['extraction' => $extraction, 'status' => 'completed'];
    }
}
