<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests\ParseDocumentMcpRequest;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;

#[Description('Parse a document into blocks of text, tables and figures, each with its page and box. Answers at once with a pending parse; poll show-parse-tool until its status is completed or failed.')]
final class ParseDocumentTool extends Tool
{
    public function handle(ParseDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The document id.')->required(),
            'parser' => $schema->string()->description('The parser to read it with, such as vision or textract. Leave out for the default.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ParseResource::structuredSchema($schema);
    }
}
