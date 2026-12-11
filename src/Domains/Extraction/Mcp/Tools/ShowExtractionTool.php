<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests\ShowExtractionMcpRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;

#[Description('Show an extraction: its status, and once completed its values and what in the document backs each.')]
final class ShowExtractionTool extends Tool
{
    public function handle(ShowExtractionMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'extraction' => $schema->string()->description('The extraction id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ExtractionResource::structuredSchema($schema);
    }
}
