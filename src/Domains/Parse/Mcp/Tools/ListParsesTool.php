<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Parse\Data\ListParsesData;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests\ListParsesMcpRequest;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;

#[Description('List the parses of a document, newest first. Cursor paginated.')]
final class ListParsesTool extends Tool
{
    public function handle(ListParsesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The document id.')->required(),
        ] + ListParsesData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ParseResource::collectionSchema($schema, ListParsesData::pagination());
    }
}
