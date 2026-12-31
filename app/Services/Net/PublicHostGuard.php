<?php

namespace App\Services\Net;

use App\Services\Mail\HostResolver;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Which hosts from user input the server may connect to: only names whose
 * addresses are all public (no SSRF into the own network).
 */
class PublicHostGuard
{
    /** Not public although PHP's filter flags let them pass: shared address space (CGNAT, VPNs), benchmarking, multicast, IPv4 inside IPv6. */
    private const BLOCKED_RANGES = [
        '100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/4',
        '::ffff:0:0/96', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16', 'ff00::/8',
    ];

    public function __construct(private readonly HostResolver $resolver) {}

    /** @return list<string> all addresses of the host, empty when it does not exist */
    public function resolve(string $host): array
    {
        return $this->resolver->resolve($host);
    }

    /** @param  list<string>  $ips */
    public function allPublic(array $ips): bool
    {
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
                || IpUtils::checkIp($ip, self::BLOCKED_RANGES)) {
                return false;
            }
        }

        return true;
    }
}
