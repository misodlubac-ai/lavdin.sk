<?php

/**
 * View: errors/error
 * Generic HTTP Error Response
 *
 * Architectural Role:
 * Generic HTTP error response page rendering standard error codes (400, 403, 404, 500)
 * with user-friendly error card and action buttons.
 *
 * Layout Mode:
 * Standalone lightweight error card document.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View or \App\Core\Exceptions\ExceptionHandler.
 *
 * Layout & Partial Dependencies:
 * - Security: CSP style nonce attribute
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var int            $code                  HTTP status code (e.g. 403, 404, 500)
 * @var string         $message               Error message or user-friendly description
 * @var string         $title                 Page title string
 * @var string         $armor                 Content Security Policy style armor attribute
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

$code ??= 500;
$message ??= 'An unexpected error occurred.';
$title ??= "Error {$code}";
?>
<!DOCTYPE html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <style <?= $armor ?? ''; ?>>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            text-align: center;
        }

        .error-container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            max-width: 500px;
            width: 90%;
        }

        h1 {
            color: #ef4444;
            margin-top: 0;
            font-size: 2rem;
        }

        p {
            font-size: 1.1rem;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            background-color: #3b82f6;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            transition: background-color 0.2s;
        }

        .btn:hover {
            background-color: #2563eb;
        }
    </style>
</head>

<body>
    <div class="error-container">
        <h1><?= htmlspecialchars($title) ?></h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="/" class="btn">Návrat na domovskú stránku</a>
    </div>
</body>

</html>