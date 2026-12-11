<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Enums;

/**
 * How far a block's box can be trusted: measured by OCR, or estimated by
 * the model that read the page.
 */
enum Grounding: string
{
    case Measured = 'measured';
    case Estimated = 'estimated';
}
