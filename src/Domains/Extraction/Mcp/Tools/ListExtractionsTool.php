<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ListExtractionsData;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests\ListExtractionsMcpRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;

#[Description('List the extractions made from a parse, newest first. Cursor paginated.')]
final class ListExtractionsTool extends Tool
{
    public function handle(ListExtractionsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
        ] + ListExtractionsData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ExtractionResource::collectionSchema($schema, ListExtractionsData::pagination());
    }
}
