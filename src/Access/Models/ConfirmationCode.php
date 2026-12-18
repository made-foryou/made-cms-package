<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Access\Builders\ConfirmationCodeBuilder;
use Made\CmsPackage\Database\Factories\Access\ConfirmationCodeFactory;

/**
 * A one-time code that was mailed to a logged-in editor to confirm it is them. It only works in the browser that
 * asked for it (session_hash) and never logs anybody in.
 *
 * @property int $id
 * @property int $editor_id
 * @property string $code_hash
 * @property int $attempts
 * @property string $session_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Editor $editor
 *
 * @method static ConfirmationCodeBuilder query()
 */
class ConfirmationCode extends Model
{
    /** @use HasFactory<ConfirmationCodeFactory> */
    use HasFactory;

    protected $table = 'cms_confirmation_codes';

    protected $fillable = [
        'editor_id',
        'code_hash',
        'attempts',
        'session_hash',
        'expires_at',
        'consumed_at',
    ];

    protected $hidden = [
        'code_hash',
        'session_hash',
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
    public function newEloquentBuilder(mixed $query): ConfirmationCodeBuilder
    {
        return new ConfirmationCodeBuilder($query);
    }

    protected static function newFactory(): ConfirmationCodeFactory
    {
        return ConfirmationCodeFactory::new();
    }
}
