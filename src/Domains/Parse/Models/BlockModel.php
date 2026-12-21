<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Support\Tables;

/**
 * One block of a parse, addressed by its reference (`p1-b3`): what an
 * extracted field cites as its source.
 *
 * @property int $id
 * @property int $parse_id
 * @property string $reference
 * @property int $page
 * @property int $position
 * @property BlockType $type
 * @property int|null $level
 * @property string $text
 * @property float|null $left
 * @property float|null $top
 * @property float|null $width
 * @property float|null $height
 * @property Grounding $grounding
 * @property float|null $confidence
 * @property Carbon|null $created_at
 * @property ParseModel $parse
 */
final class BlockModel extends Model
{
    use DispatchesModelEvents;

    public const null UPDATED_AT = null;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('blocks');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'position' => 'integer',
            'type' => BlockType::class,
            'level' => 'integer',
            'grounding' => Grounding::class,
            'left' => 'float',
            'top' => 'float',
            'width' => 'float',
            'height' => 'float',
            'confidence' => 'float',
        ];
    }

    /**
     * @return BelongsTo<ParseModel, $this>
     */
    public function parse(): BelongsTo
    {
        return $this->belongsTo(ParseModel::class, 'parse_id');
    }

    /**
     * Where the block sits on its page, when its parser said.
     */
    public function box(): ?Box
    {
        if ($this->left === null || $this->top === null || $this->width === null || $this->height === null) {
            return null;
        }

        return new Box($this->left, $this->top, $this->width, $this->height);
    }

    /**
     * The block as its parser read it.
     */
    public function toParsedBlock(): ParsedBlock
    {
        return new ParsedBlock($this->page, $this->type, $this->text, $this->box(), $this->grounding, $this->confidence, $this->level);
    }
}
