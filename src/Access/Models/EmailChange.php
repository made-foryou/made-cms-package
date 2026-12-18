<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Access\Builders\EmailChangeBuilder;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

/**
 * An editor changing their address: the code mailed to the new address, which only works in the browser that asked
 * for it (session_hash), and once it matched the link the old address got to undo the change.
 *
 * @property int $id
 * @property int $editor_id
 * @property string $email
 * @property string $previous_email
 * @property string $code_hash
 * @property int $attempts
 * @property string $session_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $confirmed_at
 * @property string|null $undo_hash
 * @property CarbonImmutable|null $undo_expires_at
 * @property CarbonImmutable|null $undone_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Editor $editor
 *
 * @method static EmailChangeBuilder query()
 */
class EmailChange extends Model
{
    /** @use HasFactory<EmailChangeFactory> */
    use HasFactory;

    protected $table = 'cms_email_changes';

    protected $fillable = [
        'editor_id',
        'email',
        'previous_email',
        'code_hash',
        'attempts',
        'session_hash',
        'expires_at',
        'consumed_at',
        'confirmed_at',
        'undo_hash',
        'undo_expires_at',
        'undone_at',
    ];

    protected $hidden = [
        'code_hash',
        'session_hash',
        'undo_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'undo_expires_at' => 'immutable_datetime',
            'undone_at' => 'immutable_datetime',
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
    public function newEloquentBuilder(mixed $query): EmailChangeBuilder
    {
        return new EmailChangeBuilder($query);
    }

    protected static function newFactory(): EmailChangeFactory
    {
        return EmailChangeFactory::new();
    }
}
