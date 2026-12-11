<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Enums;

/**
 * What an analysis works out about a parse.
 */
enum AnalysisKind: string
{
    /** Which type of document each page is, and where one document ends and the next begins. */
    case Split = 'split';

    /** The parse's sections, as a table of contents. */
    case Outline = 'outline';

    /** A schema of the fields the document holds, to extract with. */
    case Schema = 'schema';
}
