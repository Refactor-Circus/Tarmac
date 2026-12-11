<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;

/**
 * An uploaded document.
 *
 * @mixin DocumentModel
 */
final class DocumentResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'name' => $schema->string()->required(),
            'mime_type' => $schema->string()->required(),
            'bytes' => $schema->integer()->required(),
            'sha256' => $schema->string()->description('The SHA-256 of the file, to tell whether two uploads are the same.')->required(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentModel $document */
        $document = $this->resource;

        return [
            'id' => $document->uuid,
            'name' => $document->name,
            'mime_type' => $document->mime_type,
            'bytes' => $document->bytes,
            'sha256' => $document->sha256,
            'created_at' => $document->created_at->toIso8601String(),
        ];
    }
}
