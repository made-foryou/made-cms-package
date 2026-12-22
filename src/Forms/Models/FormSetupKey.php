<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Database\Factories\Forms\FormSetupKeyFactory;
use Made\CmsPackage\Forms\Builders\FormSetupKeyBuilder;

/**
 * The key of a form the code of the site set up once; it stays when the form goes.
 *
 * @property int $id
 * @property string $key the key of the form
 * @property int|null $form_id the form with that key; null once an editor removed it
 * @property CarbonImmutable|null $created_at when the code set it up first
 * @property CarbonImmutable|null $updated_at
 *
 * @method static FormSetupKeyBuilder query()
 */
class FormSetupKey extends Model
{
    /** @use HasFactory<FormSetupKeyFactory> */
    use HasFactory;

    protected $table = 'cms_form_setup_keys';

    protected $fillable = [
        'key',
        'form_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_id' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): FormSetupKeyBuilder
    {
        return new FormSetupKeyBuilder($query);
    }

    protected static function newFactory(): FormSetupKeyFactory
    {
        return FormSetupKeyFactory::new();
    }
}
