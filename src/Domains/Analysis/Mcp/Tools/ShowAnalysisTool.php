<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests\ShowAnalysisMcpRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

#[Description('Show an analysis: its status, and once completed what it worked out.')]
final class ShowAnalysisTool extends Tool
{
    public function handle(ShowAnalysisMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'analysis' => $schema->string()->description('The analysis id.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AnalysisResource::structuredSchema($schema);
    }
}
