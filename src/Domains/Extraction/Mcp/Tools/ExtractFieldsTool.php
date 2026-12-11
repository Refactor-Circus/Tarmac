<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests\ExtractFieldsMcpRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;

#[Description('Extract the fields of a JSON Schema from a parse. Each value cites the blocks it was read from and is marked when the document does not back it. Answers at once with a pending extraction; poll show-extraction-tool until its status is completed or failed. It may be asked for while the parse is still running.')]
final class ExtractFieldsTool extends Tool
{
    public function handle(ExtractFieldsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
            'schema' => $schema->object()->description('The fields to find, as a JSON Schema: {"type": "object", "properties": {...}}. Properties are strings, numbers, integers, booleans, nested objects, or arrays of those; give each a description, and list the ones that must be found under required.')->required(),
            'instructions' => $schema->string()->description('Anything the extractor should know about these fields, such as which of two dates is meant.'),
            'first_page' => $schema->integer()->description('Read only from this page on: one document of a split file.'),
            'last_page' => $schema->integer()->description('Read only up to this page.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ExtractionResource::structuredSchema($schema);
    }
}
