<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * The urls of the screen Formulieren, without scheme and host and with the base path of apps in a subdirectory.
 */
final class FormLinks
{
    public static function index(): string
    {
        return self::url('made-cms-package.screens.forms');
    }

    /**
     * Nieuw formulier: the steps, and Klaar once they made the form.
     */
    public static function create(): string
    {
        return self::url('made-cms-package.forms.create');
    }

    public static function store(): string
    {
        return self::url('made-cms-package.forms.store');
    }

    /**
     * The row of a form on the screen.
     */
    public static function row(int $formId): string
    {
        return self::index().'#'.self::rowId($formId);
    }

    public static function rowId(int $formId): string
    {
        return 'made-cms-formulier-'.$formId;
    }

    /**
     * Where "Opnieuw sturen" of a form goes.
     */
    public static function resend(int $formId): string
    {
        return self::url('made-cms-package.forms.resend', ['form' => $formId]);
    }

    /**
     * @param  array<string, int>  $parameters
     */
    private static function url(string $name, array $parameters = []): string
    {
        return request()->getBaseUrl().route($name, $parameters, false);
    }
}
