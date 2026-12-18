<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;

/**
 * One block of a parse.
 *
 * @mixin BlockModel
 */
final class BlockResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'reference' => $schema->string()->description('What an extracted field cites, such as p1-b3.')->required(),
            'page' => $schema->integer()->description('Counted from 1.')->required(),
            'type' => $schema->string()->enum(array_column(BlockType::cases(), 'value'))->required(),
            'level' => $schema->integer()->min(1)->max(6)->nullable()->description('A title\'s or heading\'s depth, 1 to 6, when its parser knows it.')->required(),
            'text' => $schema->string()->description('The block\'s text; a table is a Markdown table.')->required(),
            'box' => $schema->object([
                'left' => $schema->number()->required(),
                'top' => $schema->number()->required(),
                'width' => $schema->number()->required(),
                'height' => $schema->number()->required(),
            ])->nullable()->description('Where it sits on the page, as fractions of the page\'s width and height from its top left corner.')->required(),
            'grounding' => $schema->string()->enum(array_column(Grounding::cases(), 'value'))->description('measured: the box comes from OCR. estimated: the model that read the page placed it.')->required(),
            'confidence' => $schema->number()->nullable()->description('Between 0 and 1, from a parser that measures it.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var BlockModel $block */
        $block = $this->resource;

        return [
            'reference' => $block->reference,
            'page' => $block->page,
            'type' => $block->type->value,
            'level' => $block->level,
            'text' => $block->text,
            'box' => $block->box()?->toArray(),
            'grounding' => $block->grounding->value,
            'confidence' => $block->confidence,
        ];
    }
}
