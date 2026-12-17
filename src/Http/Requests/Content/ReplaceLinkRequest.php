<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Cms\RedirectForm;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Support\Locale;

/**
 * "Vervang" of a destination: a page of the site, or what is typed as an address, as "Naar" of a redirect. A bare
 * email address or phone number is read as one, so an editor need not know mailto: or tel:. It carries the address of
 * the screen Links, and a refusal goes back to the open form.
 */
final class ReplaceLinkRequest extends LauncherRequest
{
    /** A phone number as typed without tel:, told apart from a path by its first sign. */
    private const string BARE_PHONE = '~^[+0][0-9\s().\-/]*$~';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'to_kind' => ['required', 'string', Rule::in([RedirectForm::PAGE, RedirectForm::ADDRESS])],
            'page' => ['nullable', 'required_if:to_kind,'.RedirectForm::PAGE, 'integer', 'min:1'],
            'address' => ['nullable', 'required_if:to_kind,'.RedirectForm::ADDRESS, 'string', 'max:'.LinkTarget::MAX_URL_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to_kind.*' => self::text('errors.address'),
            'page.*' => self::text('errors.page'),
            'address.*' => self::text('errors.address'),
        ];
    }

    public function toData(): LinkTarget
    {
        $target = $this->input('to_kind') === RedirectForm::PAGE
            ? LinkTarget::page($this->integer('page'))
            : self::typed($this->string('address')->trim()->value());

        return $target ?? $this->rejectWith('address', self::text('errors.address'));
    }

    public function search(): LinkSearch
    {
        return LinksAddress::read($this->request->all());
    }

    public function shown(): int
    {
        return LinksAddress::shown($this->request->all());
    }

    protected function getRedirectUrl(): string
    {
        $link = $this->route('link');

        return $link instanceof Link ? LinksAddress::replacing($link->id, $this->search()->filter, $this->shown()) : parent::getRedirectUrl();
    }

    private static function typed(string $typed): ?LinkTarget
    {
        return match (true) {
            filter_var($typed, FILTER_VALIDATE_EMAIL) !== false => LinkTarget::from(['email' => $typed]),
            preg_match(self::BARE_PHONE, $typed) === 1 => LinkTarget::from(['tel' => $typed]),
            default => RedirectForm::address($typed),
        };
    }

    private static function text(string $key): string
    {
        return (string) __('made-cms-package::links.screen.replace.'.$key, [], Locale::launcher());
    }
}
