<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Support;

/**
 * A parse its parser is still working on in the background. The handle is
 * what the parser is asked for its result with.
 */
final readonly class PendingParse
{
    public function __construct(public string $handle) {}
}
