<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests\ShowParseMcpRequest;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;

#[Description('Show a parse: its status, and once completed the document as Markdown and its blocks.')]
final class ShowParseTool extends Tool
{
    public function handle(ShowParseMcpRequest $request): Response|ResponseFactory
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
        return ParseResource::structuredSchema($schema);
    }
}
