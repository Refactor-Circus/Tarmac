<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Requests\ShowDocumentMcpRequest;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;

#[Description('Show a document.')]
final class ShowDocumentTool extends Tool
{
    public function handle(ShowDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The document id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DocumentResource::structuredSchema($schema);
    }
}
