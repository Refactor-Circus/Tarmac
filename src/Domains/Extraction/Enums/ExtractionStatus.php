<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Enums;

/**
 * Where an extraction stands.
 */
enum ExtractionStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Whether the extraction is over, however it ended.
     */
    public function settled(): bool
    {
        return in_array($this, [self::Completed, self::Failed], true);
    }
}
