<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Forms;

use Illuminate\Foundation\Http\FormRequest;
use Made\CmsPackage\Forms\Data\Submission;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Http\Site\FormPost;
use Made\CmsPackage\Support\VisitorNetwork;

/**
 * What a visitor sends with a form on the site. It checks nothing itself: the fields of the form do (CheckAnswers), as
 * an editor decides what they are.
 */
final class SubmitFormRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(Form $form): Submission
    {
        $post = FormPost::of($this);

        return new Submission($form, $post->sent, $post->page, VisitorNetwork::of($this->ip()));
    }
}
