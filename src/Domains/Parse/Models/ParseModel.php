<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Services\MarkdownAssembler;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Tarmac\Support\Tables;

/**
 * One reading of a document by one parser: its blocks and their Markdown.
 *
 * @property int $id
 * @property string $uuid
 * @property int $document_id
 * @property string $parser
 * @property ParseStatus $status
 * @property int|null $page_count
 * @property string|null $markdown
 * @property string|null $failure
 * @property array<string, int>|null $usage
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property DocumentModel $document
 * @property Collection<int, BlockModel> $blocks
 * @property Collection<int, ExtractionModel> $extractions
 */
final class ParseModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('parses');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParseStatus::class,
            'page_count' => 'integer',
            'usage' => 'array',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DocumentModel, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(DocumentModel::class, 'document_id');
    }

    /**
     * @return HasMany<BlockModel, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(BlockModel::class, 'parse_id')->orderBy('position');
    }

    /**
     * @return HasMany<ExtractionModel, $this>
     */
    public function extractions(): HasMany
    {
        return $this->hasMany(ExtractionModel::class, 'parse_id')->orderBy('id');
    }

    /**
     * Each page's Markdown, keyed by page number from 1, for every page of
     * the parse: its blocks as the parse's Markdown writes them, without the
     * page comments and running headers or footers. A page with nothing to
     * show is an empty string; a parse without blocks answers none.
     *
     * @return array<int, string>
     */
    public function pageMarkdown(): array
    {
        $blocks = array_values($this->blocks->map(fn (BlockModel $block): ParsedBlock => $block->toParsedBlock())->all());

        return $blocks === [] ? [] : app(MarkdownAssembler::class)->pages($blocks, $this->page_count ?? 0);
    }
}
