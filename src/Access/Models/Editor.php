<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Models;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Made\CmsPackage\Access\Builders\EditorBuilder;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

/**
 * An account of the CMS. Editors live next to the users of the host site and never mix with them.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property CarbonImmutable|null $password_changed_at null for no password, or one from before the column
 * @property Collection<int, Role> $roles
 * @property string|null $remember_token
 * @property CarbonImmutable|null $sessions_valid_from a session that started before it is logged out; null when all count
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes sha256 hashes of the unused recovery codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_used_timestep
 * @property string|null $whats_new_seen the highest version whose notes the editor saw, null for an account from before 0.3.0
 * @property Theme|null $theme the theme of the CMS the editor chose; null only on a model the database did not fill yet
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static EditorBuilder query()
 */
class Editor extends Model implements AuthenticatableContract
{
    use Authenticatable;

    /** @use HasFactory<EditorFactory> */
    use HasFactory;

    protected $table = 'cms_editors';

    protected $fillable = [
        'name',
        'email',
        'password',
        'password_changed_at',
        'roles',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'two_factor_last_used_timestep',
        'whats_new_seen',
        'theme',
        'sessions_valid_from',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_changed_at' => 'immutable_datetime',
            'sessions_valid_from' => 'immutable_datetime',
            'roles' => AsEnumCollection::of(Role::class),
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'immutable_datetime',
            'two_factor_last_used_timestep' => 'integer',
            'theme' => Theme::class,
        ];
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): EditorBuilder
    {
        return new EditorBuilder($query);
    }

    protected static function newFactory(): EditorFactory
    {
        return EditorFactory::new();
    }
}
