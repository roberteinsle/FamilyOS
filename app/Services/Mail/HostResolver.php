<?php

namespace App\Services\Mail;

/** DNS lookup for SMTP hosts (A and AAAA). Bound in the container so tests can fake it. */
class HostResolver
{
    /** @return list<string> IP addresses of the host; an IP literal resolves to itself. */
    public function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $ips = [];
        foreach ([DNS_A => 'ip', DNS_AAAA => 'ipv6'] as $type => $field) {
            $records = @dns_get_record($host, $type);
            foreach ($records ?: [] as $record) {
                if (isset($record[$field]) && is_string($record[$field])) {
                    $ips[] = $record[$field];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
