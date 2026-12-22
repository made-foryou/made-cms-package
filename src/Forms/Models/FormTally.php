<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Database\Factories\Forms\FormTallyFactory;
use Made\CmsPackage\Forms\Builders\FormTallyBuilder;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;

/**
 * How many submissions a form got on one day.
 *
 * @property int $id
 * @property int $form_id
 * @property string $day the date (2026-12-22) in the timezone of the app
 * @property SubmissionOutcome $outcome
 * @property int $count
 * @property CarbonImmutable|null $last_at when the last of them came in
 *
 * @method static FormTallyBuilder query()
 */
class FormTally extends Model
{
    /** @use HasFactory<FormTallyFactory> */
    use HasFactory;

    protected $table = 'cms_form_tallies';

    public $timestamps = false;

    protected $fillable = [
        'form_id',
        'day',
        'outcome',
        'count',
        'last_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_id' => 'integer',
            // Not a date cast: that writes a time along, which SQLite keeps, so the unique index would let a second row
            // of the day in.
            'day' => 'string',
            'outcome' => SubmissionOutcome::class,
            'count' => 'integer',
            'last_at' => 'immutable_datetime',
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
    public function newEloquentBuilder(mixed $query): FormTallyBuilder
    {
        return new FormTallyBuilder($query);
    }

    protected static function newFactory(): FormTallyFactory
    {
        return FormTallyFactory::new();
    }
}
