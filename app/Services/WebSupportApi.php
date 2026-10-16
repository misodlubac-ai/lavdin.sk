<?php

declare(strict_types=1);

/**
 * Lavdin.sk - Local Services & Appointment Booking Platform
 *
 * Architecture Role: External Hosting & DNS Management API Client
 * Subsystem: Services / Infrastructure
 *
 * Responsibilities:
 * - Integrates with WebSupport.sk REST API to manage tenant domain DNS records, automated subdomains, and mail services.
 * - Handles HMAC-SHA1 request signing and HTTP Basic authentication as required by the WebSupport REST API protocol.
 * - Provisions DNS records (A, CNAME, TXT) for multi-tenant custom domains and wildcard subdomains.
 * - Manages cURL HTTP transport across GET, POST, PUT, and DELETE methods with custom headers and error handling.
 *
 * Callers / Consumers:
 * - SuperAdmin tenant provisioning (`App\Services\SuperAdmin\SuperAdminCompanies`)
 * - Domain setup and routing automation controllers
 *
 * Configuration:
 * - Reads constants `WEBSUPPORT_API_KEY` and `WEBSUPPORT_API_SECRET` defined in platform environment configuration.
 *
 * @package App\Services
 */

namespace App\Services;

use Exception;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * WebSupport REST API Client
 * Used to manage DNS, Emails, FTP, and other WebSupport services.
 * Requires PHP cURL extension.
 *
 * Provides RESTful communication with WebSupport.sk infrastructure services,
 * supporting HMAC signature generation over the canonical HTTP method, path, and timestamp.
 */
class WebSupportApi
{
    /**
     * WebSupport REST API access key (identifier).
     *
     * @var string
     */
    private string $apiKey;

    /**
     * WebSupport REST API secret key used for HMAC-SHA1 signature computation.
     *
     * @var string
     */
    private string $secret;

    /**
     * WebSupport API base endpoint URL.
     *
     * @var string
     */
    private string $baseUrl = 'https://rest.websupport.sk/v1'; // v1 is widely supported, or can use v2 depending on endpoint

    /**
     * Initialize WebSupport API client with credentials from platform configuration.
     */
    public function __construct()
    {
        // Credentials can be added to Config.php
        $this->apiKey = defined('WEBSUPPORT_API_KEY') ? WEBSUPPORT_API_KEY : '';
        $this->secret = defined('WEBSUPPORT_API_SECRET') ? WEBSUPPORT_API_SECRET : '';
    }

    /**
     * Set a custom base URL (e.g. for v2 API)
     *
     * @param string $url Base endpoint URL without trailing slash.
     * @return void
     */
    public function setBaseUrl(string $url): void
    {
        $this->baseUrl = rtrim($url, '/');
    }

    /**
     * Verify if the API credentials are provided.
     *
     * @return bool True if both API key and secret key are non-empty.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey) && !empty($this->secret);
    }

    /**
     * Send a request to the WebSupport API.
     * WebSupport REST API requires HMAC Authentication or Basic Auth depending on version.
     * The official documentation usually uses Basic Auth with apiKey as username and secret as password.
     *
     * Constructs canonical request string: METHOD PATH TIMESTAMP
     * Signs it with HMAC-SHA1 using the secret key, and sends via Authorization: Basic <key>:<signature>.
     *
     * @param string $method HTTP method: 'GET', 'POST', 'PUT', or 'DELETE'.
     * @param string $endpoint API URI path (e.g. '/user/self/zone/example.sk/record').
     * @param array<string, mixed> $data Request body data for POST/PUT/DELETE, or query parameters for GET.
     * @return mixed Decoded JSON response payload.
     * @throws Exception If credentials are not configured, cURL fails, or an HTTP error status (>= 400) is returned.
     */
    public function request(string $method, string $endpoint, array $data = [])
    {
        // Guard against execution without configured API credentials
        if (!$this->isConfigured()) {
            throw new Exception("WebSupport API credentials are not configured.");
        }

        $url = "{$this->baseUrl}/" . ltrim($endpoint, '/');
        $ch = curl_init();

        // Generate HMAC signature
        $timestamp = time();
        $dateStr = gmdate('Ymd\THis\Z', $timestamp);
        $path = parse_url($url, PHP_URL_PATH);

        // Canonical request string as specified by WebSupport API: "<METHOD> <PATH> <TIMESTAMP>"
        $canonicalRequest = strtoupper($method) . ' ' . $path . ' ' . $timestamp;
        $signature = hash_hmac('sha1', $canonicalRequest, $this->secret);

        // Authorization header format: "Basic base64(apiKey:signature)"
        $authHeader = 'Basic ' . base64_encode("{$this->apiKey}:$signature");

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            "Date: $dateStr",
            "Authorization: $authHeader"
        ];

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Configure HTTP method and payload transport
        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'PUT':
                $methodStr = 'PUT';
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $methodStr);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'DELETE':
                $methodStrDel = 'DELETE';
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $methodStrDel);
                if (!empty($data)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'GET':
                if (!empty($data)) {
                    $query = http_build_query($data);
                    curl_setopt($ch, CURLOPT_URL, "$url?$query");
                }
                break;
            default:
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
                break;
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        // Execute request and inspect transport results
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        if ($response === false) {
            throw new Exception("WebSupport API cURL error: $error");
        }

        $decoded = json_decode($response, true);

        // Handle WebSupport API error status responses
        if ($httpCode >= 400) {
            $errorMessage = $decoded['message'] ?? 'API Error';
            throw new Exception("WebSupport API Error ($httpCode): $errorMessage");
        }

        return $decoded;
    }

    /**
     * Example: Get user profile details
     *
     * Retrieves account information for the authenticated user.
     *
     * @return mixed Account profile data.
     * @throws Exception On API or network failure.
     */
    public function getUserProfile()
    {
        return $this->request('GET', '/user');
    }

    /**
     * Example: Get all DNS records for a domain
     *
     * Fetches all active DNS records in the domain's DNS zone.
     *
     * @param string $domain Fully qualified domain name (e.g. 'lavdin.sk').
     * @return mixed List of DNS record objects.
     * @throws Exception On API or network failure.
     */
    public function getDnsRecords(string $domain)
    {
        return $this->request('GET', "/user/self/zone/$domain/record");
    }

    /**
     * Example: Create a new DNS record (e.g. for a subdomain)
     *
     * Creates a new DNS record in the specified zone.
     *
     * @param string $domain Zone domain name (e.g. 'lavdin.sk').
     * @param string $type Record type (e.g. 'A', 'CNAME', 'TXT', 'MX').
     * @param string $name Subdomain prefix or '@' for zone apex.
     * @param string $content Target IP address, hostname, or TXT record value.
     * @param int $ttl Time to live in seconds (default 600).
     * @return mixed Response object from WebSupport API.
     * @throws Exception On API or network failure.
     */
    public function createDnsRecord(string $domain, string $type, string $name, string $content, int $ttl = 600)
    {
        $data = [
            'type' => strtoupper($type),
            'name' => $name,
            'content' => $content,
            'ttl' => $ttl
        ];

        return $this->request('POST', "/user/self/zone/$domain/record", $data);
    }
}

