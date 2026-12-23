<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The network a request comes from, for every limit that counts per network.
 */
final class VisitorNetwork
{
    /**
     * An IPv4 address as it is (also written as IPv6), an IPv6 address as its /64, because one connection usually gets
     * a whole /64 to pick addresses from. Whoever comes without an address shares one limit.
     */
    public static function of(?string $ip): string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return 'unknown';
        }

        return IpUtils::anonymize($ip, 0, 8);
    }
}
