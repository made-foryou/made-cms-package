<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Illuminate\Support\ConfigurationUrlParser;

/**
 * Whether the mail of the site leaves it: the mailer it sends with and the address it sends from, read the way Laravel
 * reads them. Without an address to send from, a mail fails; a mailer that writes to the log or keeps mail in memory
 * sends nothing at all, also when it is only the last resort of a failover.
 */
final class SiteMail
{
    /**
     * The transports that never hand a mail to anyone.
     */
    private const array KEEPING = ['log', 'array'];

    /**
     * The transports that hand a mail to one of the mailers in them.
     */
    private const array COMBINING = ['failover', 'roundrobin'];

    /**
     * The name of the mailer the site sends with (mail.default); null when there is none.
     */
    public static function mailer(): ?string
    {
        $mailer = config('mail.default');

        return is_string($mailer) && $mailer !== '' ? $mailer : null;
    }

    /**
     * The transport of the default mailer (smtp, ses, failover, log…); null when that mailer is not set up.
     */
    public static function transport(): ?string
    {
        $mailer = self::mailer();

        return $mailer === null ? null : self::transportOf(self::setup($mailer));
    }

    /**
     * Every mailer a mail may leave through: the default mailer, or the mailers in it when it is a failover or a round
     * robin.
     *
     * @return array<string, ?string> the transport per mailer, null for a mailer that is not set up
     */
    public static function mailers(): array
    {
        $mailers = [];
        $combined = [];
        $waiting = array_filter([self::mailer()], is_string(...));

        while ($waiting !== []) {
            $mailer = array_shift($waiting);
            $setup = self::setup($mailer);
            $transport = self::transportOf($setup);

            if (! in_array($transport, self::COMBINING, true)) {
                $mailers[$mailer] = $transport;
            } elseif (! in_array($mailer, $combined, true)) {
                $combined[] = $mailer;
                $inside = is_array($setup['mailers'] ?? null) ? $setup['mailers'] : [];
                $waiting = [...array_values(array_filter($inside, is_string(...))), ...$waiting];
            }
        }

        return $mailers;
    }

    /**
     * Whether a transport writes a mail to the log or keeps it in memory, instead of handing it on.
     */
    public static function keeps(?string $transport): bool
    {
        return in_array($transport, self::KEEPING, true);
    }

    /**
     * Whether every mailer a mail may leave through is set up and hands it on. One that keeps it is enough to lose a
     * submission: to the CMS the mail went out.
     */
    public static function delivers(): bool
    {
        $mailers = self::mailers();

        return $mailers !== [] && array_all($mailers, fn (?string $transport): bool => $transport !== null && ! self::keeps($transport));
    }

    /**
     * The address every mail of the CMS comes from: that of the site (mail.from.address), or else of its mailer; null
     * when there is neither.
     */
    public static function fromAddress(): ?string
    {
        $mailer = self::mailer();

        return self::addressOrNull(config('mail.from.address'))
            ?? ($mailer === null ? null : self::addressOrNull(config("mail.mailers.{$mailer}.from.address")));
    }

    /**
     * How a mailer is set up, with what its url says over the rest, as Laravel does; empty when it is not.
     *
     * @return array<array-key, mixed>
     */
    private static function setup(string $mailer): array
    {
        $setup = config("mail.mailers.{$mailer}");

        if (! is_array($setup)) {
            return [];
        }

        if (is_string($setup['url'] ?? null)) {
            $setup = [...$setup, ...(new ConfigurationUrlParser)->parseConfiguration($setup)];
            $setup['transport'] = $setup['driver'] ?? null;
        }

        return $setup;
    }

    /**
     * @param  array<array-key, mixed>  $setup
     */
    private static function transportOf(array $setup): ?string
    {
        $transport = $setup['transport'] ?? null;

        return is_string($transport) && $transport !== '' ? $transport : null;
    }

    private static function addressOrNull(mixed $address): ?string
    {
        $address = is_string($address) ? trim($address) : '';

        return $address === '' ? null : $address;
    }
}
