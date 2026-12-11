<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Closure;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The IP addresses a host of an address stands for, and whether such an address is public: what the check of the links
 * (HttpProbe) connects to, so it never asks the server itself or a network behind it.
 */
final class HostAddresses
{
    /** Multicast and broadcast, which IpUtils::PRIVATE_SUBNETS leaves out (255.255.255.255 lies in 240.0.0.0/4). */
    private const array RESERVED = ['224.0.0.0/4', 'ff00::/8'];

    /** @var (Closure(string): list<string>)|null */
    private static ?Closure $resolver = null;

    /**
     * The addresses a host stands for, as curl reads it: an IP address in any notation curl and a browser accept (one
     * number, shortened, octal, hexadecimal) the address it means, localhost and every name under it this machine, any
     * other name its A and AAAA records. Empty for a name that does not exist and for a host that ends in a number but
     * is no IPv4 address, which a browser refuses as well.
     *
     * @return list<string>
     */
    public static function of(string $host): array
    {
        $host = rtrim(strtolower(trim($host, '[]')), '.');

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return [$host];
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return ['127.0.0.1', '::1'];
        }

        if (self::endsInNumber($host)) {
            $address = self::ipv4($host);

            return $address === null ? [] : [$address];
        }

        $addresses = array_filter(
            (self::$resolver ?? self::lookUp(...))($host),
            fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP) !== false,
        );

        return array_values(array_unique($addresses));
    }

    /**
     * Whether an address lies outside the server and every private or reserved network: loopback, the private and
     * link-local networks (the metadata of a cloud server), shared address space, multicast and their IPv6
     * counterparts, also an IPv4 address mapped in IPv6.
     */
    public static function isPublic(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP) !== false
            && ! IpUtils::isPrivateIp($address)
            && ! IpUtils::checkIp($address, self::RESERVED);
    }

    /**
     * Looks a name up with the given resolver instead of DNS, so a test never asks a real one; null looks names up again.
     *
     * @param  (Closure(string): list<string>)|null  $resolver
     */
    public static function resolveUsing(?Closure $resolver): void
    {
        self::$resolver = $resolver;
    }

    /**
     * The A records from the resolver of the system (also the hosts file, as curl reads it) and the AAAA records.
     *
     * @return list<string>
     */
    private static function lookUp(string $name): array
    {
        $ipv4 = gethostbynamel($name) ?: [];
        $ipv6 = @dns_get_record($name, DNS_AAAA) ?: [];

        return [...$ipv4, ...array_map(fn (array $record): string => (string) ($record['ipv6'] ?? ''), $ipv6)];
    }

    /**
     * Whether a browser takes the host for an IPv4 address: its last part is a number, decimal or hexadecimal.
     */
    private static function endsInNumber(string $host): bool
    {
        $parts = explode('.', $host);
        $last = end($parts);

        return preg_match('/\A(?:\d+|0x[0-9a-f]*)\z/', $last) === 1;
    }

    /**
     * Reads an IPv4 address as a browser and curl do: one to four parts, each decimal, octal (a leading 0) or
     * hexadecimal (0x), the last part filling the bytes that are left. Null when it is no address.
     */
    private static function ipv4(string $host): ?string
    {
        $parts = explode('.', $host);

        if (count($parts) > 4) {
            return null;
        }

        $numbers = [];

        foreach ($parts as $part) {
            $number = self::number($part);

            if ($number === null) {
                return null;
            }

            $numbers[] = $number;
        }

        $last = array_pop($numbers);

        foreach ($numbers as $number) {
            if ($number > 255) {
                return null;
            }
        }

        if ($last >= 256 ** (4 - count($numbers))) {
            return null;
        }

        $address = $last;

        foreach ($numbers as $index => $number) {
            $address += $number * 256 ** (3 - $index);
        }

        return long2ip($address);
    }

    private static function number(string $part): ?int
    {
        return match (true) {
            $part === '' => null,
            preg_match('/\A0x([0-9a-f]*)\z/', $part, $hex) === 1 => $hex[1] === '' ? 0 : self::fits(hexdec($hex[1])),
            preg_match('/\A0([0-7]*)\z/', $part, $octal) === 1 => $octal[1] === '' ? 0 : self::fits(octdec($octal[1])),
            preg_match('/\A[1-9]\d*\z/', $part) === 1 => self::fits(strlen($part) > 10 ? PHP_INT_MAX : (int) $part),
            default => null,
        };
    }

    /**
     * A number of a part, when it fits in 32 bits; a larger one makes no address.
     */
    private static function fits(int|float $number): ?int
    {
        return is_int($number) && $number <= 0xFFFFFFFF ? $number : null;
    }
}
