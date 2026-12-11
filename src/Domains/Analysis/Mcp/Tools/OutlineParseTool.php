<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests\OutlineParseMcpRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

#[Description('Build the table of contents of a parse: result.sections holds its sections, nested, each with its title, level, page and the block that is its heading. Answers at once with a pending analysis; poll show-analysis-tool.')]
final class OutlineParseTool extends Tool
{
    public function handle(OutlineParseMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AnalysisResource::structuredSchema($schema);
    }
}
