<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

/**
 * An analysis of a parse.
 *
 * @mixin AnalysisModel
 */
final class AnalysisResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'parse' => $schema->string()->description('The parse id.')->required(),
            'kind' => $schema->string()->enum(array_column(AnalysisKind::cases(), 'value'))->required(),
            'status' => $schema->string()->enum(array_column(AnalysisStatus::cases(), 'value'))->description('Poll until it is completed or failed. It stays pending while its parse is still running.')->required(),
            'input' => $schema->object()->nullable()->description('What it was asked with: a split\'s types, a schema\'s instructions.')->required(),
            'result' => $schema->object()->nullable()->description('split: pages (each page\'s type and whether it starts a document) and segments (type, first_page, last_page). outline: sections, nested (title, level, block, page, children). schema: schema, a JSON Schema to extract with.')->required(),
            'needs_review' => $schema->boolean()->description('Whether part of the answer could not be tied to the parse: a page left without a type, a section citing no block.')->required(),
            'failure' => $schema->string()->nullable()->required(),
            'usage' => $schema->object()->nullable()->required(),
            'created_at' => $schema->string()->required(),
            'finished_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var AnalysisModel $analysis */
        $analysis = $this->resource;

        return [
            'id' => $analysis->uuid,
            'parse' => $analysis->parse->uuid,
            'kind' => $analysis->kind->value,
            'status' => $analysis->status->value,
            'input' => $analysis->input === [] ? null : $analysis->input,
            'result' => $analysis->result,
            'needs_review' => $analysis->needs_review,
            'failure' => $analysis->failure,
            'usage' => $analysis->usage,
            'created_at' => $analysis->created_at->toIso8601String(),
            'finished_at' => $analysis->finished_at?->toIso8601String(),
        ];
    }
}
