<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Tarmac\Support\Tables;

/**
 * The fields of one schema, read from one parse: the values shaped as the
 * schema, and each field with the blocks that back it.
 *
 * @property int $id
 * @property string $uuid
 * @property int $parse_id
 * @property ExtractionStatus $status
 * @property array<string, mixed> $schema
 * @property string|null $instructions
 * @property int|null $first_page
 * @property int|null $last_page
 * @property array<string, mixed>|null $result
 * @property list<array<string, mixed>>|null $fields
 * @property bool $needs_review
 * @property string|null $failure
 * @property array<string, int>|null $usage
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property ParseModel $parse
 */
final class ExtractionModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('extractions');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ExtractionStatus::class,
            'schema' => 'array',
            'first_page' => 'integer',
            'last_page' => 'integer',
            'result' => 'array',
            'fields' => 'array',
            'needs_review' => 'boolean',
            'usage' => 'array',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ParseModel, $this>
     */
    public function parse(): BelongsTo
    {
        return $this->belongsTo(ParseModel::class, 'parse_id');
    }
}
