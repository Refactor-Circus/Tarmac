<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Requests\StoreDocumentMcpRequest;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;

#[Description('Upload a document, a PDF or an image, to parse and extract from. Answers with its id.')]
final class StoreDocumentTool extends Tool
{
    public function handle(StoreDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The file name, such as invoice.pdf.')->required(),
            'content' => $schema->string()->description('The file, base64 encoded.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DocumentResource::structuredSchema($schema);
    }
}
