<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Enums;

/**
 * Why an extracted field should be looked at by a person.
 */
enum ReviewReason: string
{
    /** The field has a value and cites no block. */
    case NoSource = 'no_source';

    /** The field cites a block its parse does not have. */
    case UnknownBlock = 'unknown_block';

    /** The value is not in the text of the blocks the field cites. */
    case NotFoundInSource = 'not_found_in_source';

    /** A cited block was read with less than `tarmac.review.min_confidence`. */
    case LowConfidence = 'low_confidence';

    /** The schema requires the field and the document gave no value. */
    case MissingRequired = 'missing_required';

    /** The value is not of the type, or one of the values, the schema names. */
    case TypeMismatch = 'type_mismatch';
}
