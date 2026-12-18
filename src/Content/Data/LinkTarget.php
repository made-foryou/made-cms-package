<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Closure;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Support\Site;

/**
 * Where a link goes, in its normalised form: a page or a file of the media library by its id, an address as typed, an
 * email in small letters with its subject, or a phone number as "+" and digits. Two links that go to the same place have the same key, so the
 * destination is stored once (cms_links).
 */
final readonly class LinkTarget
{
    /** The keys a value names a destination with, one of them (an email with its subject next to it). */
    public const array FIELDS = ['page', 'url', 'email', 'tel', 'file'];

    public const int MAX_URL_LENGTH = 2048;

    public const int MAX_SUBJECT_LENGTH = 255;

    /** The id of a strip a link goes to: what MakeStrip gives (a uuid), and the letters, digits and dashes of an older one. */
    public const string STRIP_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

    // A path never starts with two slashes, also not with "/\": the browser reads both as another site.
    private const string URL_PATTERN = '~^(?:https?://\S+|mailto:\S+|tel:\S+|/(?![/\\\\])\S*|#\S*)$~i';

    // Digits with the spaces, brackets, dots, dashes and slashes people write a number with, after an optional "+".
    private const string PHONE_PATTERN = '~^\+?[0-9\s().\-/]+$~';

    private function __construct(
        public LinkKind $kind,
        public ?int $pageId = null,
        public ?string $url = null,
        public ?string $email = null,
        public ?string $subject = null,
        public ?string $phone = null,
        public ?int $mediaId = null,
        public ?string $stripId = null,
    ) {}

    public static function page(int $id): self
    {
        return new self(LinkKind::Page, pageId: $id);
    }

    /**
     * A strip on a page, by the id it keeps for its life: the link lands on the strip wherever it moves.
     */
    public static function strip(int $pageId, string $stripId): self
    {
        return new self(LinkKind::Strip, pageId: $pageId, stripId: $stripId);
    }

    /**
     * A document of the media library.
     */
    public static function file(int $id): self
    {
        return new self(LinkKind::File, mediaId: $id);
    }

    /**
     * The destination of a value as a field takes it: {"page": id}, {"page": id, "strip": "…"}, {"url": "…"},
     * {"email": "…", "subject": "…"}, {"tel": "…"} or {"file": id}, exactly one of them. An address with mailto: or tel:
     * is an email or a phone number when it is nothing more. Null for anything else, also for an address a browser would
     * read as another site.
     */
    public static function from(mixed $value): ?self
    {
        if (! is_array($value)) {
            return null;
        }

        $given = array_values(array_filter(self::FIELDS, static fn (string $key): bool => ($value[$key] ?? null) !== null));

        if (count($given) !== 1 || (isset($value['subject']) && $given[0] !== 'email') || (isset($value['strip']) && $given[0] !== 'page')) {
            return null;
        }

        return match ($given[0]) {
            'page' => isset($value['strip']) ? self::stripOf($value['page'], $value['strip']) : self::of($value['page'], self::page(...)),
            'file' => self::of($value['file'], self::file(...)),
            'url' => self::fromUrl($value['url']),
            'email' => self::email($value['email'], $value['subject'] ?? null),
            default => self::phone($value['tel']),
        };
    }

    /**
     * Whether the value is an address an editor may give: https, http, mailto, tel, a path on the site or an anchor.
     *
     * @phpstan-assert-if-true string $value
     */
    public static function isAddress(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value) <= self::MAX_URL_LENGTH && preg_match(self::URL_PATTERN, $value) === 1;
    }

    /**
     * The key that finds the destination again: the same for every way of writing it.
     */
    public function key(): string
    {
        return hash('sha256', $this->kind->value.':'.match ($this->kind) {
            LinkKind::Page => (string) $this->pageId,
            LinkKind::Address => (string) $this->url,
            LinkKind::Email => $this->email."\n".$this->subject,
            LinkKind::Phone => (string) $this->phone,
            LinkKind::File => (string) $this->mediaId,
            LinkKind::Strip => $this->pageId.'#'.$this->stripId,
        });
    }

    /**
     * The default of a new destination: an address on another site and a file open in a new tab, so the site stays open
     * behind it; everything else opens in the same tab. No rel.
     */
    public function defaults(): LinkOptions
    {
        $newTab = match ($this->kind) {
            LinkKind::File => true,
            LinkKind::Address => self::isElsewhere((string) $this->url),
            default => false,
        };

        return new LinkOptions($newTab, []);
    }

    /**
     * The address a browser opens; null for a page, a strip and a file, whose address is looked up (FindLinks).
     */
    public function href(): ?string
    {
        return match ($this->kind) {
            LinkKind::Page, LinkKind::Strip, LinkKind::File => null,
            LinkKind::Address => $this->url,
            LinkKind::Email => 'mailto:'.$this->email.($this->subject === null ? '' : '?subject='.rawurlencode($this->subject)),
            LinkKind::Phone => 'tel:'.$this->phone,
        };
    }

    /**
     * The destination as a field stores it until it is one (ResolveLinks): a page and a file by their id, a strip by its
     * page and its id, anything else as its address.
     *
     * @return array{page: int}|array{page: int, strip: string}|array{file: int}|array{url: string}
     */
    public function input(): array
    {
        return match ($this->kind) {
            LinkKind::Page => ['page' => (int) $this->pageId],
            LinkKind::Strip => ['page' => (int) $this->pageId, 'strip' => (string) $this->stripId],
            LinkKind::File => ['file' => (int) $this->mediaId],
            default => ['url' => (string) $this->href()],
        };
    }

    /**
     * The destination as the picker of a link shows it again: a page and a file by their id, a strip by its page and its
     * id, an email with its subject, a phone number, anything else as its address. The side panel sends it back as it
     * is, so a link keeps its kind.
     *
     * @return array{page: int}|array{page: int, strip: string}|array{url: string}|array{email: string, subject?: string}|array{tel: string}|array{file: int}
     */
    public function fields(): array
    {
        return match ($this->kind) {
            LinkKind::Page => ['page' => (int) $this->pageId],
            LinkKind::Strip => ['page' => (int) $this->pageId, 'strip' => (string) $this->stripId],
            LinkKind::Address => ['url' => (string) $this->url],
            LinkKind::Email => ['email' => (string) $this->email, ...($this->subject === null ? [] : ['subject' => $this->subject])],
            LinkKind::Phone => ['tel' => (string) $this->phone],
            LinkKind::File => ['file' => (int) $this->mediaId],
        };
    }

    /**
     * The address on this site as from its root ("/teams?jaar=2026#jeugd"): a path, or an http(s) address on the host
     * of the site, with or without www. Null for an address elsewhere, an anchor and any other kind.
     */
    public function onSite(): ?string
    {
        if ($this->kind !== LinkKind::Address || $this->url === null) {
            return null;
        }

        if (str_starts_with($this->url, '/')) {
            return $this->url;
        }

        if (self::hostOf($this->url) !== mb_strtolower(Site::host()) || preg_match('~^https?://[^/?#]*(.*)$~i', $this->url, $match) !== 1) {
            return null;
        }

        return str_starts_with($match[1], '/') ? $match[1] : '/'.$match[1];
    }

    /**
     * The domain of an address on the web, in small letters and without www ("example.com"); null for a path, an anchor and
     * any other kind.
     */
    public function host(): ?string
    {
        return $this->kind === LinkKind::Address && $this->url !== null ? self::hostOf($this->url) : null;
    }

    /**
     * @param  Closure(int): self  $make
     */
    private static function of(mixed $id, Closure $make): ?self
    {
        return is_int($id) || (is_string($id) && ctype_digit($id)) ? $make((int) $id) : null;
    }

    private static function stripOf(mixed $pageId, mixed $stripId): ?self
    {
        if (! is_string($stripId) || preg_match(self::STRIP_PATTERN, $stripId) !== 1) {
            return null;
        }

        return self::of($pageId, static fn (int $id): self => self::strip($id, $stripId));
    }

    private static function fromUrl(mixed $url): ?self
    {
        $url = is_string($url) ? trim($url) : null;

        if (! self::isAddress($url)) {
            return null;
        }

        return match (true) {
            stripos($url, 'mailto:') === 0 => self::fromMailto($url),
            stripos($url, 'tel:') === 0 => self::phone(rawurldecode(substr($url, 4))),
            default => null,
        } ?? new self(LinkKind::Address, url: $url);
    }

    /**
     * An email with at most a subject; a mailto: with more (cc, body) stays an address.
     */
    private static function fromMailto(string $url): ?self
    {
        $parts = explode('?', substr($url, 7), 2);
        parse_str($parts[1] ?? '', $query);

        if (array_diff(array_keys($query), ['subject']) !== []) {
            return null;
        }

        return self::email(rawurldecode($parts[0]), $query['subject'] ?? null);
    }

    private static function email(mixed $email, mixed $subject): ?self
    {
        $email = is_string($email) ? mb_strtolower(trim($email)) : '';
        $subject = is_string($subject) ? trim($subject) : null;

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || ($subject !== null && mb_strlen($subject) > self::MAX_SUBJECT_LENGTH)) {
            return null;
        }

        return new self(LinkKind::Email, email: $email, subject: $subject === '' ? null : $subject);
    }

    private static function phone(mixed $phone): ?self
    {
        $phone = is_string($phone) ? trim($phone) : '';
        $digits = (string) preg_replace('/\D/', '', $phone);

        if (preg_match(self::PHONE_PATTERN, $phone) !== 1 || strlen($digits) < 3 || strlen($digits) > 20) {
            return null;
        }

        return new self(LinkKind::Phone, phone: (str_starts_with($phone, '+') ? '+' : '').$digits);
    }

    /**
     * Whether an address is an http(s) address on another host than the site, with or without www.
     */
    private static function isElsewhere(string $url): bool
    {
        $host = self::hostOf($url);

        return $host !== null && $host !== mb_strtolower(Site::host());
    }

    /**
     * The host of an http(s) address in small letters and without www, null for any other address.
     */
    private static function hostOf(string $url): ?string
    {
        $host = preg_match('~^https?://~i', $url) === 1 ? parse_url($url, PHP_URL_HOST) : null;

        return is_string($host) ? mb_strtolower((string) preg_replace('/^www\./i', '', $host)) : null;
    }
}
