<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Support;

use RefactorCircus\Keystone\Database\Tables as KeystoneTables;

/**
 * The table each of Tarmac's records lives in, from the `tarmac.tables`
 * config key. Models and the migration ask here, so renaming a table is one
 * config change made before the migrations run.
 */
final class Tables extends KeystoneTables
{
    protected const string CONFIG = 'tarmac.tables';

    /**
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'documents' => 'tarmac_documents',
        'parses' => 'tarmac_parses',
        'blocks' => 'tarmac_blocks',
        'extractions' => 'tarmac_extractions',
        'analyses' => 'tarmac_analyses',
    ];
}
