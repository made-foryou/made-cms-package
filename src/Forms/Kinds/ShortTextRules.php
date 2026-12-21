<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\ShortTextContent;

final class ShortTextRules extends KindRules
{
    /**
     * The most characters a short text holds, also when the editor sets no limit.
     */
    public const int MAX_LENGTH = 255;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['content', 'placeholder', 'max_length'], $path);

        return [
            'content' => $this->tidyCase($settings, 'content', ShortTextContent::class, ShortTextContent::Free, $path),
            'placeholder' => $this->tidyText($settings, 'placeholder', self::PLACEHOLDER_MAX_LENGTH, $path),
            'max_length' => $this->tidyLimit($settings, 'max_length', self::MAX_LENGTH, $path),
        ];
    }

    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): ?string
    {
        $text = $this->sentLine($sent);

        if ($text === null) {
            return null;
        }

        $max = $this->intSetting($settings, 'max_length') ?? self::MAX_LENGTH;

        if (mb_strlen($text) > $max) {
            $this->refuseAnswer(AnswerError::TooLong, ['max' => $max]);
        }

        return match (ShortTextContent::tryFrom($this->stringSetting($settings, 'content') ?? '')) {
            ShortTextContent::PostalCode => $this->postcode($text),
            ShortTextContent::Url => $this->url($text),
            default => $text,
        };
    }

    /**
     * A Dutch postcode as the post office writes it, 1234 AB. Its digits never start with 0, and the letters are
     * never SA, SD or SS.
     */
    private function postcode(string $text): string
    {
        if (preg_match('/^([1-9]\d{3}) ?([a-z]{2})$/i', $text, $parts) !== 1 || in_array(strtoupper($parts[2]), ['SA', 'SD', 'SS'], true)) {
            $this->refuseAnswer(AnswerError::PostcodeInvalid);
        }

        return $parts[1].' '.strtoupper($parts[2]);
    }

    /**
     * A web address on a domain, with https:// before it when the visitor left its start out.
     */
    private function url(string $text): string
    {
        $url = preg_match('~^[a-z][a-z\d+.-]*://~i', $text) === 1 ? $text : 'https://'.$text;
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true) || ! str_contains($host, '.')) {
            $this->refuseAnswer(AnswerError::UrlInvalid);
        }

        return $url;
    }

    protected function checks(array $settings): array
    {
        $max = $this->intSetting($settings, 'max_length');

        return array_values(array_filter([
            match (ShortTextContent::tryFrom($this->stringSetting($settings, 'content') ?? '')) {
                ShortTextContent::PostalCode => new AnswerRefusal(AnswerError::PostcodeInvalid),
                ShortTextContent::Url => new AnswerRefusal(AnswerError::UrlInvalid),
                default => null,
            },
            $max === null ? null : new AnswerRefusal(AnswerError::TooLong, ['max' => $max]),
        ]));
    }

    /**
     * A web address stays a text: a visitor may leave out its start, which a browser refuses in a field for addresses.
     */
    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        $content = ShortTextContent::tryFrom($this->stringSetting($settings, 'content') ?? '') ?? ShortTextContent::Free;

        return array_filter([
            'type' => 'text',
            'maxlength' => $this->intSetting($settings, 'max_length') ?? self::MAX_LENGTH,
            'autocomplete' => $content->autocomplete(),
            'inputmode' => $content === ShortTextContent::Url ? 'url' : null,
            'placeholder' => $this->stringSetting($settings, 'placeholder'),
        ], fn (string|int|null $value): bool => $value !== null);
    }
}
