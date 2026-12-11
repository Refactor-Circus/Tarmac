<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Enums;

/**
 * Where an analysis stands.
 */
enum AnalysisStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Whether the analysis is over, however it ended.
     */
    public function settled(): bool
    {
        return in_array($this, [self::Completed, self::Failed], true);
    }
}
