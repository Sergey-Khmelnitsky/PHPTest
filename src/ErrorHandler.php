<?php

declare(strict_types=1);

namespace App;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(Throwable $throwable): void
    {
        error_log(
            $throwable::class . ': ' . $throwable->getMessage()
            . ' in ' . $throwable->getFile() . ':' . $throwable->getLine()
            . "\n" . $throwable->getTraceAsString()
        );

        if (headers_sent()) {
            return;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        if (str_starts_with($path, '/api')) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => [
                    'code' => 'server_error',
                    'message' => 'An unexpected error occurred.',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        $template = dirname(__DIR__) . '/templates/500.tpl';
        if (is_file($template)) {
            readfile($template);
            return;
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>500</title></head>'
            . '<body><h1>500</h1><p>An unexpected error occurred.</p></body></html>';
    }
}
