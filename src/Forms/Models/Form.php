<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Database\Factories\Forms\FormFactory;
use Made\CmsPackage\Forms\Builders\FormBuilder;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FormState;

/**
 * A form of the site: its fields in their order, what happens with a submission and whether it takes them.
 *
 * @property int $id
 * @property string $key what the site finds the form by; it never changes
 * @property string $name the name editors know it by
 * @property FormState $state
 * @property string|null $purpose in one sentence what the form asks the data for; null while the editor wrote none
 * @property string|null $mail_to the address a submission goes to; null for the default address of the site at the moment it mails (FindFormRecipient)
 * @property bool $confirms whether the sender gets a mail that the form arrived
 * @property AfterSending $after_sending
 * @property string|null $thanks_message the text a visitor reads after sending; null for the default text
 * @property int|null $thanks_link_id the destination (cms_links) a visitor goes to after sending, when after_sending is a page; null for none
 * @property CarbonImmutable|null $closed_at when the form closed last; null while it is not closed
 * @property int|null $created_by the editor who made it; null when made from code or when the editor is gone
 * @property int|null $updated_by the editor who changed it last
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static FormBuilder query()
 */
class Form extends Model
{
    /** @use HasFactory<FormFactory> */
    use HasFactory;

    protected $table = 'cms_forms';

    protected $fillable = [
        'key',
        'name',
        'state',
        'purpose',
        'mail_to',
        'confirms',
        'after_sending',
        'thanks_message',
        'thanks_link_id',
        'closed_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => FormState::class,
            'confirms' => 'boolean',
            'after_sending' => AfterSending::class,
            'thanks_link_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'closed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Every field of the form, also the fields it removed.
     *
     * @return HasMany<FormField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class, 'form_id');
    }

    /**
     * @param  QueryBuilder  $query
     */
    public function newEloquentBuilder(mixed $query): FormBuilder
    {
        return new FormBuilder($query);
    }

    protected static function newFactory(): FormFactory
    {
        return FormFactory::new();
    }
}
