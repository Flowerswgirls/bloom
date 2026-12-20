<?php
/**
 * Error handling for Bloom. Owner: Asel (M1).
 *
 * - Unhandled exceptions (for example a database failure) show a friendly
 *   500 page. Details go to the PHP error log, never to the visitor.
 * - show_404() and show_403() render the matching page and stop the script.
 *
 * Loaded automatically by includes/functions.php.
 */

/** Is debug mode on? (set 'debug' => true in includes/config.php) */
function is_debug(): bool
{
    return function_exists('app_config') && !empty(app_config()['debug']);
}

/** Standalone friendly 500 page. Does not use header.php, because the failure may be in the shared code. */
function show_500(string $debugDetail = ''): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $home = function_exists('url') ? url('index.php') : '/';
    $detail = '';
    if (is_debug() && $debugDetail !== '') {
        $detail = '<pre style="text-align:left;white-space:pre-wrap;background:#f6f6f6;padding:1rem;border-radius:8px;">'
            . htmlspecialchars($debugDetail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Something went wrong | Fialka</title></head>'
        . '<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:4rem auto;padding:0 1rem;text-align:center;">'
        . '<h1>Something went wrong</h1>'
        . '<p>Sorry, we could not complete your request. Please try again in a moment.</p>'
        . '<p><a href="' . htmlspecialchars($home, ENT_QUOTES, 'UTF-8') . '">Back to the home page</a></p>'
        . $detail
        . '</body></html>';
    exit;
}

/** Exception handler: log the details, show the friendly page. */
function bloom_exception_handler(Throwable $e): void
{
    error_log(sprintf(
        '[bloom] Uncaught %s: %s in %s:%d',
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));
    show_500(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine());
}

/** Turn on logging; show errors on screen only in debug mode. */
function bloom_register_error_handling(): void
{
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    ini_set('display_errors', is_debug() ? '1' : '0');
    set_exception_handler('bloom_exception_handler');
}

/**
 * Render the 404 page and stop. Call it for unknown ids, missing records
 * and anything else that "does not exist".
 *   $id = validate_int($_GET['id'] ?? null, 1);
 *   if ($id === null) { show_404(); }
 */
function show_404(): void
{
    if (!headers_sent()) {
        http_response_code(404);
    }
    require __DIR__ . '/../pages/404.php';
    exit;
}

/**
 * Render the 403 page and stop. Call it when the user is logged in but
 * is not allowed to see the page or record. $message is optional.
 */
function show_403(string $message = ''): void
{
    if (!headers_sent()) {
        http_response_code(403);
    }
    require __DIR__ . '/../pages/403.php';
    exit;
}
