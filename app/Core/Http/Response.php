<?php

declare(strict_types=1);

namespace App\Core\Http;

use function date;
use function defined;
use function dirname;
use function file_put_contents;
use function header;
use function headers_sent;
use function http_response_code;
use function is_dir;
use function json_encode;
use function max;
use function microtime;
use function mkdir;
use function preg_replace;
use function round;
use function sprintf;

/**
 * HTTP Response Representation and Emitter
 *
 * Encapsulates response payload (string body, status code, headers),
 * calculates end-to-end request duration, appends Server-Timing headers,
 * logs slow requests exceeding performance thresholds, and emits the response.
 *
 * Architectural Role: HTTP response transport and execution telemetry.
 * Upstream Callers:
 *   - Controllers, Middlewares, ExceptionHandler, Router.
 * Downstream Dependencies:
 *   - Global functions: http_response_code(), header(), file_put_contents().
 *   - Telemetry file: storage/logs/slow_requests.log.
 */
class Response
{
    /** @var bool Guards against duplicate slow request log writes per request */
    private static bool $slowRequestLogged = false;

    /**
     * Initializes the HTTP Response.
     *
     * @param string $content Response body content
     * @param int $statusCode HTTP status code (defaults to 200)
     * @param array<string, string> $headers Key-value array of HTTP response headers
     */
    public function __construct(private string $content = '', private int $statusCode = 200, private array $headers = [])
    {
    }

    /**
     * Sets or overwrites an HTTP response header.
     *
     * @param string $name Header name
     * @param string $value Header value
     * @return self
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Retrieves an HTTP response header value.
     *
     * @param string $name Header name
     * @return string|null
     */
    public function getHeader(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    /**
     * Returns all configured response headers.
     *
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Returns the HTTP status code.
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Returns the response body content.
     *
     * @return string
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Calculates the execution duration in milliseconds since request inception.
     *
     * Uses APP_START constant or $_SERVER['REQUEST_TIME_FLOAT'] as reference.
     *
     * @return float Duration in milliseconds rounded to 2 decimal places.
     */
    public static function calculateDuration(): float
    {
        $start = defined('APP_START') ? APP_START : ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
        return max(0.0, round((microtime(true) - (float) $start) * 1000, 2));
    }

    /**
     * Injects the Server-Timing header for telemetry tracking.
     *
     * @param float|null $durationMs Optional explicit duration; defaults to calculateDuration().
     * @return self
     */
    public function withServerTiming(?float $durationMs = null): self
    {
        $durationMs ??= self::calculateDuration();
        $this->headers['Server-Timing'] = "total;dur={$durationMs}";
        return $this;
    }

    /**
     * Emits the HTTP response to the client.
     *
     * Injects Server-Timing telemetry header, sets HTTP status code, emits all headers,
     * logs slow requests exceeding threshold, and flushes response body content.
     *
     * @return void
     */
    public function send(): void
    {
        $durationMs = self::calculateDuration();
        if (!isset($this->headers['Server-Timing'])) {
            $this->headers['Server-Timing'] = "total;dur={$durationMs}";
        }

        if (!headers_sent()) {
            http_response_code($this->statusCode);
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        self::logSlowRequest($durationMs);

        echo $this->content;
    }

    /**
     * Logs request telemetry if execution time exceeds the specified threshold.
     *
     * Writes to storage/logs/slow_requests.log with sanitized method, URI, and IP.
     *
     * @param float $durationMs Measured execution duration in milliseconds
     * @param float $thresholdMs Duration threshold to trigger logging (default 500ms)
     * @param bool $force When true, bypasses single-log guard per request
     * @return bool True if a slow request entry was logged, false otherwise
     */
    public static function logSlowRequest(float $durationMs, float $thresholdMs = 500.0, bool $force = false): bool
    {
        if ($durationMs > $thresholdMs) {
            if (self::$slowRequestLogged && !$force) {
                return false;
            }
            self::$slowRequestLogged = true;

            $logDir = defined('LAVDIN_LOG_DIR') ? (string) LAVDIN_LOG_DIR : dirname(__DIR__, 3) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }

            $timestamp = date('Y-m-d H:i:s');
            $rawMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $rawUri = $_SERVER['REQUEST_URI'] ?? '/';
            $rawIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

            // Sanitize CR/LF/TAB first (log-injection guard), then keep the URL path only:
            // query strings may carry personal data (e.g. ?user_name=<e-mail>) and must not be logged.
            $method = preg_replace('/[\r\n\t]/', '', $rawMethod);
            $uriClean = preg_replace('/[\r\n\t]/', '', $rawUri);
            $uri = parse_url($uriClean, PHP_URL_PATH);
            if (!is_string($uri) || $uri === '') {
                $uri = (string) strtok($uriClean, '?#');
            }
            $ip = preg_replace('/[\r\n\t]/', '', $rawIp);

            $logFile = "$logDir/slow_requests.log";
            // Size cap: rotate to a single .1 backup once the log exceeds 5 MB.
            if (@filesize($logFile) > 5 * 1024 * 1024) {
                @rename($logFile, $logFile . '.1');
            }

            $logLine = sprintf("[%s] Method: %s | URI: %s | IP: %s | Duration: %.2fms\n", $timestamp, $method, $uri, $ip, $durationMs);
            @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
            return true;
        }
        return false;
    }

    /**
     * Resets the slow request logged flag for test isolation or persistent workers.
     *
     * @return void
     */
    public static function resetSlowRequestLogged(): void
    {
        self::$slowRequestLogged = false;
    }

    /**
     * Factory method creating a JSON HTTP response with standard cache-control headers.
     *
     * @param array $data Data array to encode into JSON
     * @param int $statusCode HTTP status code (default 200)
     * @return self
     */
    public static function json(array $data, int $statusCode = 200): self
    {
        $json = json_encode($data);
        if ($json === false) {
            $json = json_encode(['error' => 'JSON encoding failed']);
        }
        return new self(
            $json,
            $statusCode,
            [
                'Content-Type' => 'application/json',
                'Cache-Control' => 'no-cache, must-revalidate',
                'Expires' => '0'
            ]
        );
    }

    /**
     * Factory method creating an HTTP redirect response.
     *
     * @param string $url Destination redirect URL
     * @param int $statusCode HTTP status code (default 302)
     * @return self
     */
    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self('', $statusCode, ['Location' => $url]);
    }
}
