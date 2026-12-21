<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Made\CmsPackage\Database\Factories\Forms\FormSubmissionFactory;
use Made\CmsPackage\Forms\Builders\FormSubmissionBuilder;
use Made\CmsPackage\Forms\Enums\MailFailure;

/**
 * What a visitor sent with a form, kept until its mail is out.
 *
 * @property int $id
 * @property int $form_id
 * @property array<string, mixed> $answers the answers by the key of their field, as CheckAnswers tidied them
 * @property string|null $sent_from the address of the page it was sent from (/contact); null when it is not known
 * @property string|null $mailed_to the address of the last attempt to mail it; null before one, or without an address
 * @property CarbonImmutable|null $mailed_at when the mail got out; null while it waits
 * @property int $attempts how often mailing it was tried and failed
 * @property CarbonImmutable|null $last_attempt_at when mailing it failed last
 * @property MailFailure|null $last_failure why mailing it failed last
 * @property CarbonImmutable|null $next_attempt_at from when it may be mailed again
 * @property CarbonImmutable|null $claimed_until until when one run is mailing it, so no other run mails it as well
 * @property CarbonImmutable|null $created_at when it came in
 * @property CarbonImmutable|null $updated_at
 *
 * @method static FormSubmissionBuilder query()
 */
class FormSubmission extends Model
{
    /** @use HasFactory<FormSubmissionFactory> */
    use HasFactory;

    protected $table = 'cms_form_submissions';

    protected $fillable = [
        'form_id',
        'answers',
        'sent_from',
        'mailed_to',
        'mailed_at',
        'attempts',
        'last_attempt_at',
        'last_failure',
        'next_attempt_at',
        'claimed_until',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_id' => 'integer',
            'answers' => 'array',
            'attempts' => 'integer',
            'last_failure' => MailFailure::class,
            'mailed_at' => 'immutable_datetime',
            'last_attempt_at' => 'immutable_datetime',
            'next_attempt_at' => 'immutable_datetime',
            'claimed_until' => 'immutable_datetime',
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
    public function newEloquentBuilder(mixed $query): FormSubmissionBuilder
    {
        return new FormSubmissionBuilder($query);
    }

    protected static function newFactory(): FormSubmissionFactory
    {
        return FormSubmissionFactory::new();
    }
}
