<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Support;

/**
 * One value an extractor read: where in the schema it goes, and the blocks
 * it says the value came from.
 */
final readonly class ExtractedField
{
    /**
     * @param  string  $path  Such as `invoice_number` or `line_items[0].sku`.
     * @param  list<string>  $blocks  Block references, such as `p1-b3`.
     */
    public function __construct(
        public string $path,
        public string|int|float|bool|null $value,
        public array $blocks = [],
    ) {}
}
