<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * A parse of a document. Its Markdown and blocks are given when it is shown.
 *
 * @mixin ParseModel
 */
final class ParseResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'document' => $schema->string()->description('The document id.')->required(),
            'parser' => $schema->string()->required(),
            'status' => $schema->string()->enum(array_column(ParseStatus::cases(), 'value'))->description('Poll until it is completed or failed.')->required(),
            'page_count' => $schema->integer()->nullable()->required(),
            'failure' => $schema->string()->nullable()->required(),
            'usage' => $schema->object()->nullable()->description('What the parse cost, such as input_tokens and output_tokens.')->required(),
            'created_at' => $schema->string()->required(),
            'finished_at' => $schema->string()->nullable()->required(),
            'markdown' => $schema->string()->nullable()->description('The document as Markdown. When the parse is shown.'),
            'blocks' => $schema->array()->items($schema->object(BlockResource::schema($schema)))->description('In reading order. When the parse is shown.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ParseModel $parse */
        $parse = $this->resource;

        return [
            'id' => $parse->uuid,
            'document' => $parse->document->uuid,
            'parser' => $parse->parser,
            'status' => $parse->status->value,
            'page_count' => $parse->page_count,
            'failure' => $parse->failure,
            'usage' => $parse->usage,
            'created_at' => $parse->created_at->toIso8601String(),
            'finished_at' => $parse->finished_at?->toIso8601String(),
            'markdown' => $this->whenLoaded('blocks', fn (): ?string => $parse->markdown),
            'blocks' => $this->whenLoaded('blocks', fn (): array => BlockResource::collection($parse->blocks)->resolve($request)),
        ];
    }
}
