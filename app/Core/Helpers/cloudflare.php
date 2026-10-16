<?php

if (!defined('IN_LAVDIN')) {
    exit;
}

// Centralized Cloudflare Real IP Resolver
// Only trust CF/proxy headers when the actual connection comes from a known Cloudflare IP range.
if (!function_exists('_lavdin_ip_in_cidr')) {
    /**
     * Evaluates whether an IPv4 or IPv6 address belongs to a specified CIDR subnet.
     *
     * @param string $ip Client IP address
     * @param string $cidr Subnet in CIDR format (e.g. 172.64.0.0/13 or 2400:cb00::/32)
     * @return bool True if IP is contained in subnet, false otherwise
     */
    function _lavdin_ip_in_cidr(string $ip, string $cidr): bool
    {
        if (strpos($cidr, '/') === false) {
            return false;
        }
        [$subnet, $bits] = explode('/', $cidr, 2);
        $maskBits = (int) $bits;

        if (strpos($ip, ':') === false) {
            if (strpos($subnet, ':') !== false) {
                return false;
            }
            $ip_long = ip2long($ip);
            $subnet_long = ip2long($subnet);
            if ($ip_long === false || $subnet_long === false || $maskBits < 0 || $maskBits > 32) {
                return false;
            }
            $mask = $maskBits === 0 ? 0 : (~((1 << (32 - $maskBits)) - 1));
            return ($ip_long & $mask) === ($subnet_long & $mask);
        }

        if (strpos($subnet, ':') === false) {
            return false;
        }
        $ipBinary = @inet_pton($ip);
        $subnetBinary = @inet_pton($subnet);
        if ($ipBinary === false || $subnetBinary === false || $maskBits < 0 || $maskBits > 128) {
            return false;
        }
        $bytes = intdiv($maskBits, 8);
        $remBits = $maskBits % 8;
        if ($bytes > 0 && substr($ipBinary, 0, $bytes) !== substr($subnetBinary, 0, $bytes)) {
            return false;
        }
        if ($remBits === 0) {
            return true;
        }
        $ipByte = ord($ipBinary[$bytes]);
        $subnetByte = ord($subnetBinary[$bytes]);
        $maskByte = (~((1 << (8 - $remBits)) - 1)) & 0xFF;
        return ($ipByte & $maskByte) === ($subnetByte & $maskByte);
    }
}

/**
 * Returns Cloudflare's current IPv4 and IPv6 CIDR ranges.
 * Uses local cache if present, or falls back to canonical Cloudflare IPv4 + IPv6 ranges
 * without blocking web requests on outbound HTTP calls.
 */
if (!function_exists('_lavdin_get_cf_ranges')) {
    /**
     * Retrieves known Cloudflare CIDR network ranges.
     *
     * @return array<int, string> Cloudflare IPv4 and IPv6 CIDR blocks
     */
    function _lavdin_get_cf_ranges(): array
    {
        $fallback = [
            // IPv4
            '103.21.244.0/22',
            '103.22.200.0/22',
            '103.31.4.0/22',
            '104.16.0.0/13',
            '104.24.0.0/14',
            '108.162.192.0/18',
            '131.0.72.0/22',
            '141.101.64.0/18',
            '162.158.0.0/15',
            '172.64.0.0/13',
            '173.245.48.0/20',
            '188.114.96.0/20',
            '190.93.240.0/20',
            '197.234.240.0/22',
            '198.41.128.0/17',
            // IPv6
            '2400:cb00::/32',
            '2606:4700::/32',
            '2803:f800::/32',
            '2405:b500::/32',
            '2405:8100::/32',
            '2a06:98c0::/29',
            '2c0f:f248::/32',
        ];

        $cache_file = dirname(__DIR__, 3) . '/storage/cache/cf_ips.cache';
        if (file_exists($cache_file)) {
            $cached = @file_get_contents($cache_file);
            if ($cached) {
                $ranges = array_filter(array_map('trim', explode("\n", $cached)));
                if (!empty($ranges)) {
                    return array_values(array_unique([...$ranges, ...$fallback]));
                }
            }
        }

        return $fallback;
    }
}

$_real_addr = $_SERVER['ORIGINAL_REMOTE_ADDR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$_SERVER['ORIGINAL_REMOTE_ADDR'] = $_real_addr;
$_cf_ranges = _lavdin_get_cf_ranges();
$_from_cf = false;
foreach ($_cf_ranges as $_cidr) {
    if (_lavdin_ip_in_cidr($_real_addr, $_cidr)) {
        $_from_cf = true;
        break;
    }
}
if ($_from_cf && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
    $cf_ip = filter_var(trim($_SERVER['HTTP_CF_CONNECTING_IP']), FILTER_VALIDATE_IP);
    if ($cf_ip) {
        $_SERVER['REMOTE_ADDR'] = $cf_ip;
    }
} elseif (!$_from_cf && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    // Only use X-Forwarded-For if behind a trusted local proxy (e.g., 127.0.0.1)
    if (in_array($_real_addr, ['127.0.0.1', '::1'], true)) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $forwarded = filter_var(trim($ips[0]), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        if ($forwarded) {
            $_SERVER['REMOTE_ADDR'] = $forwarded;
        }
    }
}
unset($_cf_ranges, $_real_addr, $_from_cf, $_cidr);
