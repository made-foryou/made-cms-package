<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Database\Factories\Forms\FormFieldFactory;
use Made\CmsPackage\Forms\Builders\FormFieldBuilder;
use Made\CmsPackage\Forms\Enums\FieldKind;

/**
 * A field of a form. A removed field keeps its row and key, so what was sent with it can still name it.
 *
 * @property int $id
 * @property int $form_id
 * @property string $key what a submission names the field by, unique within its form; it never changes
 * @property FieldKind $kind
 * @property string $label
 * @property string|null $help the explanation under the field; null for none
 * @property bool $required
 * @property array<string, mixed> $settings what its kind needs, such as the options of a choice
 * @property int $position the place in the form, 0 for the first
 * @property CarbonImmutable|null $removed_at when the editor removed it from the form; null while it is in it
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static FormFieldBuilder query()
 */
class FormField extends Model
{
    /** @use HasFactory<FormFieldFactory> */
    use HasFactory;

    protected $table = 'cms_form_fields';

    protected $fillable = [
        'form_id',
        'key',
        'kind',
        'label',
        'help',
        'required',
        'settings',
        'position',
        'removed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_id' => 'integer',
            'kind' => FieldKind::class,
            'required' => 'boolean',
            'settings' => 'array',
            'position' => 'integer',
            'removed_at' => 'immutable_datetime',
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
    public function newEloquentBuilder(mixed $query): FormFieldBuilder
    {
        return new FormFieldBuilder($query);
    }

    protected static function newFactory(): FormFieldFactory
    {
        return FormFieldFactory::new();
    }
}
