<?php

namespace App\Services;

class DnsHostResolver
{
    /**
     * Resolve all IPv4 and IPv6 addresses for a hostname.
     *
     * @return array<int, string>
     */
    public function resolve(string $host): array
    {
        $cleanHost = trim($host, "[] \t\n\r\0\x0B");
        if ($cleanHost === '') {
            return [];
        }

        if (filter_var($cleanHost, FILTER_VALIDATE_IP) !== false) {
            return [$cleanHost];
        }

        $ips = [];

        $records = @dns_get_record($cleanHost, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ip']) && is_string($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (! empty($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $ipv4List = @gethostbynamel($cleanHost);
            if (is_array($ipv4List)) {
                foreach ($ipv4List as $ipv4) {
                    if (is_string($ipv4) && $ipv4 !== '') {
                        $ips[] = $ipv4;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
