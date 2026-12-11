<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ReviewReason;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;

/**
 * An extraction: the values, and what in the document backs each.
 *
 * @mixin ExtractionModel
 */
final class ExtractionResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'parse' => $schema->string()->description('The parse id.')->required(),
            'status' => $schema->string()->enum(array_column(ExtractionStatus::cases(), 'value'))->description('Poll until it is completed or failed. It stays pending while its parse is still running.')->required(),
            'schema' => $schema->object()->description('The schema it was asked for.')->required(),
            'instructions' => $schema->string()->nullable()->required(),
            'first_page' => $schema->integer()->nullable()->description('The first page read; null reads from the start.')->required(),
            'last_page' => $schema->integer()->nullable()->description('The last page read; null reads to the end.')->required(),
            'result' => $schema->object()->nullable()->description('The extracted values, shaped as the schema; a field the document does not give is null.')->required(),
            'fields' => $schema->array()->items($schema->object([
                'path' => $schema->string()->description('Where the value is in result, such as line_items[0].sku.')->required(),
                'value' => $schema->union(['string', 'number', 'boolean'])->nullable()->required(),
                'blocks' => $schema->array()->items($schema->object([
                    'reference' => $schema->string()->required(),
                    'page' => $schema->integer()->required(),
                    'box' => $schema->object([
                        'left' => $schema->number()->required(),
                        'top' => $schema->number()->required(),
                        'width' => $schema->number()->required(),
                        'height' => $schema->number()->required(),
                    ])->nullable()->required(),
                ]))->description('The blocks of the parse the value was read from, with where each sits on its page.')->required(),
                'grounding' => $schema->string()->enum([...array_column(Grounding::cases(), 'value'), null])->nullable()->description('measured when every cited box comes from OCR, estimated when a model placed one, null when nothing is cited.')->required(),
                'confidence' => $schema->number()->nullable()->description('That of the least certain cited block, from a parser that measures it.')->required(),
                'needs_review' => $schema->boolean()->required(),
                'reasons' => $schema->array()->items($schema->string()->enum(array_column(ReviewReason::cases(), 'value')))->description('Why it needs review.')->required(),
            ]))->nullable()->description('One entry per extracted field, and per required field the document did not give.')->required(),
            'needs_review' => $schema->boolean()->description('Whether any field does.')->required(),
            'failure' => $schema->string()->nullable()->required(),
            'usage' => $schema->object()->nullable()->description('What the extraction cost, such as input_tokens and output_tokens.')->required(),
            'created_at' => $schema->string()->required(),
            'finished_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ExtractionModel $extraction */
        $extraction = $this->resource;

        return [
            'id' => $extraction->uuid,
            'parse' => $extraction->parse->uuid,
            'status' => $extraction->status->value,
            'schema' => $extraction->schema,
            'instructions' => $extraction->instructions,
            'first_page' => $extraction->first_page,
            'last_page' => $extraction->last_page,
            'result' => $extraction->result,
            'fields' => $extraction->fields,
            'needs_review' => $extraction->needs_review,
            'failure' => $extraction->failure,
            'usage' => $extraction->usage,
            'created_at' => $extraction->created_at->toIso8601String(),
            'finished_at' => $extraction->finished_at?->toIso8601String(),
        ];
    }
}
