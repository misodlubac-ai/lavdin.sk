<?php

declare(strict_types=1);

namespace App\Core\Http;

use function array_key_exists;
use function file_get_contents;
use function is_array;
use function json_decode;
use function str_replace;
use function strtoupper;

/**
 * HTTP Request Representation
 *
 * Encapsulates incoming HTTP request data including query parameters ($_GET),
 * form/json payloads ($_POST / php://input), route attributes, and server headers.
 *
 * Architectural Role: HTTP abstraction layer for incoming requests.
 * Upstream Callers:
 *   - Bootstrap App, Router, Middleware pipeline, Controllers.
 * Downstream Dependencies:
 *   - Superglobals: $_GET, $_POST, $_SERVER, php://input.
 */
class Request
{
    /** @var array<string, mixed> Query string parameters */
    private array $get;
    /** @var array<string, mixed> POST parameters and parsed JSON payload */
    private array $post;
    /** @var array<string, mixed> Server and execution environment headers */
    private array $server;
    /** @var array<string, mixed> Internal route attributes */
    private array $attributes = [];
    /** @var array<string, mixed> Decoded JSON payload */
    private array $json = [];

    /**
     * Initializes the HTTP Request instance.
     *
     * Automatically captures and decodes raw JSON request bodies (php://input).
     *
     * @param array|null $get Query parameters (defaults to $_GET)
     * @param array|null $post Form parameters (defaults to $_POST)
     * @param array|null $server Server headers (defaults to $_SERVER)
     */
    public function __construct(?array $get = null, ?array $post = null, ?array $server = null)
    {
        $this->get = $get ?? $_GET;
        $this->post = $post ?? $_POST;
        $this->server = $server ?? $_SERVER;

        $rawInput = (string) @file_get_contents('php://input');
        if ($rawInput === '' && !empty($GLOBALS['RAW_INPUT']) && is_string($GLOBALS['RAW_INPUT'])) {
            $rawInput = $GLOBALS['RAW_INPUT'];
        }

        $json = $rawInput !== '' ? json_decode($rawInput, true) : null;
        if (!is_array($json) && !empty($GLOBALS['JSON_INPUT']) && is_array($GLOBALS['JSON_INPUT'])) {
            $json = $GLOBALS['JSON_INPUT'];
        }

        if (is_array($json)) {
            $this->json = $json;
            $this->post = [...$this->post, ...$json];
        }
    }

    /**
     * Retrieves a value from the JSON payload or the entire JSON array.
     *
     * @param string|null $key Key to retrieve, or null for entire payload
     * @param mixed $default Fallback value if key is not found
     * @return mixed
     */
    public function json(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->json;
        }
        return $this->json[$key] ?? $default;
    }

    /**
     * Retrieves an internal request attribute.
     *
     * @param string $key Attribute key
     * @param mixed $default Default value if attribute does not exist
     * @return mixed
     */
    public function getAttribute(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $default;
    }

    /**
     * Sets an internal request attribute.
     *
     * @param string $key Attribute key
     * @param int|string $value Attribute value
     * @return self
     */
    public function setAttribute(string $key, int|string $value): self
    {
        $this->attributes[$key] = $value;
        return $this;
    }

    /**
     * Retrieves a parameter from attributes or query parameters ($_GET).
     *
     * @param string $key Parameter key
     * @param mixed $default Default value if not set
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $this->get[$key] ?? $default;
    }

    /**
     * Checks if a parameter exists in attributes or query parameters.
     *
     * @param string $key Parameter key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes) || array_key_exists($key, $this->get);
    }

    /**
     * Sets a query parameter.
     *
     * @param string $key Parameter key
     * @param int|string $value Parameter value
     * @return self
     */
    public function set(string $key, int|string $value): self
    {
        $this->get[$key] = $value;
        return $this;
    }

    /**
     * Retrieves a POST/JSON parameter.
     *
     * @param string $key Parameter key
     * @param mixed $default Default value if not set
     * @return mixed
     */
    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * Sets a POST parameter.
     *
     * @param string $key Parameter key
     * @param int|string $value Parameter value
     * @return self
     */
    public function setPost(string $key, int|string $value): self
    {
        $this->post[$key] = $value;
        return $this;
    }

    /**
     * Removes a query parameter.
     *
     * @param string $key Parameter key
     * @return self
     */
    public function remove(string $key): self
    {
        unset($this->get[$key]);
        return $this;
    }

    /**
     * Removes a POST parameter.
     *
     * @param string $key Parameter key
     * @return self
     */
    public function removePost(string $key): self
    {
        unset($this->post[$key]);
        return $this;
    }

    /**
     * Checks if a POST parameter exists.
     *
     * @param string $key Parameter key
     * @return bool
     */
    public function hasPost(string $key): bool
    {
        return array_key_exists($key, $this->post);
    }

    /**
     * Returns the HTTP request method (e.g. GET, POST, PUT, DELETE).
     *
     * @return string
     */
    public function method(): string
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * Retrieves an HTTP request header by name.
     *
     * @param string $key Header name (e.g. 'Authorization', 'Content-Type')
     * @param mixed $default Default value if header is missing
     * @return string|null
     */
    public function header(string $key, $default = null): ?string
    {
        $normalizedKey = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $this->server[$normalizedKey] ?? $default;
    }

    /**
     * Returns the raw requested URI.
     *
     * @return string
     */
    public function uri(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    /**
     * Merges and returns all query and POST parameters.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return [...$this->get, ...$this->post];
    }

    /**
     * Returns the raw query parameter array.
     *
     * @return array<string, mixed>
     */
    public function getQueryArray(): array
    {
        return $this->get;
    }

    /**
     * Returns the raw POST parameter array.
     *
     * @return array<string, mixed>
     */
    public function getPostArray(): array
    {
        return $this->post;
    }
}
