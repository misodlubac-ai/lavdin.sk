<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Google OAuth Service
 *
 * @package   App\Services\Auth
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Auth\OAuthController (or AuthController login/callback actions)
 * - Downstream Dependencies:
 *   - Google Identity Services / OAuth 2.0 Endpoints:
 *     - Authorization endpoint: https://accounts.google.com/o/oauth2/v2/auth
 *     - Token exchange endpoint: https://oauth2.googleapis.com/token
 *     - UserInfo endpoint: https://www.googleapis.com/oauth2/v2/userinfo
 *   - Global helper functions: env(), error_log(), json_decode(), http_build_query()
 *   - PHP cURL extension (curl_init, curl_setopt, curl_exec, curl_getinfo)
 * - Database Tables:
 *   - None directly accessed; returned user payloads are processed upstream by User/Company models
 */

namespace App\Services\Auth;

use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt;
use function defined;
use function env;
use function error_log;
use function http_build_query;
use function json_decode;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing Google OAuth 2.0 authentication flow.
 *
 * Provides capabilities to generate consent dialog URLs, exchange authorization
 * codes for access and refresh tokens, and retrieve basic user profile data
 * (email, name, picture) via Google's OAuth2 endpoints.
 */
class OAuthService
{
    /**
     * Google OAuth 2.0 Client ID.
     *
     * @var string
     */
    private string $clientId;

    /**
     * Google OAuth 2.0 Client Secret.
     *
     * @var string
     */
    private string $clientSecret;

    /**
     * Initializes the OAuth service with client credentials.
     *
     * Falls back to environment variables GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET
     * when explicit credentials are not provided via constructor arguments.
     *
     * @param string $clientId     Optional Google OAuth Client ID override
     * @param string $clientSecret Optional Google OAuth Client Secret override
     */
    public function __construct(string $clientId = '', string $clientSecret = '')
    {
        // Resolve credentials from argument or environment variables
        $this->clientId = $clientId ?: env('GOOGLE_CLIENT_ID');
        $this->clientSecret = $clientSecret ?: env('GOOGLE_CLIENT_SECRET');
    }

    /**
     * Builds the Google OAuth2 authorization URL for redirecting users to the Google consent screen.
     *
     * Configures the standard authorization code grant parameters requesting email and profile scopes.
     *
     * @param string $redirectUri The callback URI registered in Google Cloud Console
     * @return string Fully qualified Google authorization URL with query parameters
     */
    public function getGoogleAuthUrl(string $redirectUri): string
    {
        // Define required query parameters for Google OAuth 2.0 authorization code flow
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'email profile',
            'access_type' => 'online',
            'prompt' => 'select_account'
        ];

        // Format and return absolute redirect URL
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Exchanges a temporary authorization code for OAuth access and refresh tokens.
     *
     * Performs a server-to-server POST request to Google's token endpoint via cURL.
     *
     * @param string $code        The authorization code received from the callback
     * @param string $redirectUri The redirect URI matching the initial authorization request
     * @return array<string, mixed>|null Associative array containing access_token, token_type, expires_in, etc., or null on failure
     */
    public function exchangeCodeForTokens(string $code, string $redirectUri): ?array
    {
        // Initialize cURL session for token exchange endpoint
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://oauth2.googleapis.com/token");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'code' => $code
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Execute HTTP request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        // Verify HTTP 200 OK and presence of valid JSON response
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (isset($data['access_token'])) {
                return $data;
            }
        }

        // Log exchange error if endpoint returned non-200 or malformed payload
        error_log("OAuthService: token exchange failed. Response: $response");
        return null;
    }

    /**
     * Fetches user profile information (email, ID, verified status, name) from Google.
     *
     * Issues an authorized GET request to Google's UserInfo API endpoint using the Bearer access token.
     *
     * @param string $accessToken Active Google OAuth2 access token
     * @return array<string, mixed>|null Decoded profile data array containing at least 'email', or null on failure
     */
    public function getGoogleUserInfo(string $accessToken): ?array
    {
        // Initialize cURL session with Bearer authorization header
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.googleapis.com/oauth2/v2/userinfo");
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $accessToken"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Execute GET request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        // Validate HTTP 200 OK and ensure user email is returned
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (!empty($data['email'])) {
                return $data;
            }
        }

        // Log error on request failure or missing email
        error_log("OAuthService: get user info failed. Response: $response");
        return null;
    }
}
