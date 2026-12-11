<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Enums;

/**
 * Where a parse stands.
 */
enum ParseStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Whether the parse is over, however it ended.
     */
    public function settled(): bool
    {
        return in_array($this, [self::Completed, self::Failed], true);
    }
}
