<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Tarmac\Support\Tables;

/**
 * Something worked out about a parse as a whole: how it splits into
 * documents, its outline, or a schema of its fields.
 *
 * @property int $id
 * @property string $uuid
 * @property int $parse_id
 * @property AnalysisKind $kind
 * @property AnalysisStatus $status
 * @property array<string, mixed>|null $input
 * @property array<string, mixed>|null $result
 * @property bool $needs_review
 * @property string|null $failure
 * @property array<string, int>|null $usage
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property ParseModel $parse
 */
final class AnalysisModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('analyses');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AnalysisKind::class,
            'status' => AnalysisStatus::class,
            'input' => 'array',
            'result' => 'array',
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
