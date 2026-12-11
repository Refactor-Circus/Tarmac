<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests\SplitParseMcpRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

#[Description('Classify each page of a parse as one of the document types you name, and split the parse into the documents it holds: result.pages gives each page its type, result.segments the page ranges that are one document each. Answers at once with a pending analysis; poll show-analysis-tool until its status is completed or failed. Extract from one segment by giving extract-fields-tool its first_page and last_page.')]
final class SplitParseTool extends Tool
{
    public function handle(SplitParseMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
            'types' => $schema->array()->items($schema->object([
                'name' => $schema->string()->description('Such as invoice or packing_slip.')->required(),
                'description' => $schema->string()->description('How to tell a page of this type.'),
            ]))->description('The types a page may be.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AnalysisResource::structuredSchema($schema);
    }
}
