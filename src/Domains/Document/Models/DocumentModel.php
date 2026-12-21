<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Tarmac\Support\Tables;

/**
 * An uploaded PDF or image, owned by the user who uploaded it. The file
 * itself is on the disk the document names: Tarmac's own, or, for an
 * adopted document, wherever the app already kept it.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $user_type
 * @property string|null $user_id
 * @property string $name
 * @property string $mime_type
 * @property string|null $disk
 * @property string $path
 * @property int $bytes
 * @property string $sha256
 * @property bool $adopted
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Collection<int, ParseModel> $parses
 */
final class DocumentModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['adopted' => false];

    public function getTable(): string
    {
        return Tables::name('documents');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['bytes' => 'integer', 'adopted' => 'boolean'];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<ParseModel, $this>
     */
    public function parses(): HasMany
    {
        return $this->hasMany(ParseModel::class, 'document_id')->orderBy('id');
    }

    /**
     * Whether the document was uploaded by the given user.
     */
    public function ownedBy(?Model $user): bool
    {
        return $user !== null
            && $this->user_type === $user->getMorphClass()
            && $this->user_id === (string) $user->getKey();
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }
}
