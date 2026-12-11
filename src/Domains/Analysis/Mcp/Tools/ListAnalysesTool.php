<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use RefactorCircus\Keystone\Mcp\Tool;
use RefactorCircus\Tarmac\Domains\Analysis\Data\ListAnalysesData;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests\ListAnalysesMcpRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

#[Description('List the analyses made of a parse (splits, outlines and proposed schemas), newest first. Cursor paginated.')]
final class ListAnalysesTool extends Tool
{
    public function handle(ListAnalysesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'parse' => $schema->string()->description('The parse id.')->required(),
            'kind' => $schema->string()->enum(array_column(AnalysisKind::cases(), 'value'))->description('Only this kind.'),
        ] + ListAnalysesData::pagination()->schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AnalysisResource::collectionSchema($schema, ListAnalysesData::pagination());
    }
}
