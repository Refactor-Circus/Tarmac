<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Requests\ListDocumentsMcpRequest;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;

#[Description('List the documents you may read, newest first. Cursor paginated.')]
final class ListDocumentsTool extends Tool
{
    public function handle(ListDocumentsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return ListDocumentsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DocumentResource::collectionSchema($schema, ListDocumentsData::pagination());
    }
}
