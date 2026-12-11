<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests\SuggestSchemaMcpRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

#[Description('Propose a JSON Schema of the fields a parsed document holds: result.schema can be given to extract-fields-tool as it is. Answers at once with a pending analysis; poll show-analysis-tool.')]
final class SuggestSchemaTool extends Tool
{
    public function handle(SuggestSchemaMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
            'instructions' => $schema->string()->description('What the data is wanted for, such as "accounts payable needs the totals and the line items".'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AnalysisResource::structuredSchema($schema);
    }
}
