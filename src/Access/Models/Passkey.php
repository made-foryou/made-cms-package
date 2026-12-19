<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Access\Builders\PasskeyBuilder;
use Made\CmsPackage\Database\Factories\Access\PasskeyFactory;

/**
 * A passkey an editor logs in with: its id, the record WebAuthn checks a login against (public key, counter) and the
 * name the editor gave it.
 *
 * @property int $id
 * @property int $editor_id
 * @property string $credential_id base64url
 * @property string $credential_hash sha256 of the id
 * @property string $record JSON, written and read only by Support\Passkeys
 * @property string $name
 * @property CarbonImmutable|null $last_used_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Editor $editor
 *
 * @method static PasskeyBuilder query()
 */
class Passkey extends Model
{
    /** @use HasFactory<PasskeyFactory> */
    use HasFactory;

    protected $table = 'cms_passkeys';

    protected $fillable = [
        'editor_id',
        'credential_id',
        'credential_hash',
        'record',
        'name',
        'last_used_at',
    ];

    protected $hidden = [
        'credential_hash',
        'record',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Editor, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Editor::class);
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): PasskeyBuilder
    {
        return new PasskeyBuilder($query);
    }

    protected static function newFactory(): PasskeyFactory
    {
        return PasskeyFactory::new();
    }
}
